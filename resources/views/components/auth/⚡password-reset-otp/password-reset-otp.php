<?php

use App\Mail\OtpCodeMail;
use App\Models\EmailOtp;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

new
#[Layout('components.layouts.app')]
class extends Component
{
    public int $step = 1;

    public string $email = '';

    public string $otp = '';

    public string $password = '';

    public string $password_confirmation = '';

    /**
     * STEP 1 — request a code. We ALWAYS advance to step 2 with the same neutral
     * message so a stranger can't tell whether an account exists (no enumeration).
     */
    public function sendCode(): void
    {
        $this->validate(['email' => 'required|string|email']);

        $this->ensureNotRateLimited();
        RateLimiter::hit($this->sendKey(), config('otp.send_decay_minutes') * 60);

        // Only generate + email a code for a real account; for unknown emails we do
        // nothing but still move on, so both paths look identical to the user.
        if ($user = User::where('email', Str::lower($this->email))->first()) {
            $code = EmailOtp::issue($user->email, EmailOtp::PURPOSE_PASSWORD_RESET);
            Mail::to($user->email)->send(new OtpCodeMail($code, EmailOtp::PURPOSE_PASSWORD_RESET, config('otp.ttl_minutes')));
        }

        $this->step = 2;
    }

    public function resendCode(): void
    {
        // Re-uses the same rate-limited path; keeps the user on step 2.
        $this->sendCode();
        $this->step = 2;
    }

    /**
     * STEP 2 — verify the code. Wrong guesses are counted; the code dies after the
     * configured max attempts or once expired.
     */
    public function verifyCode(): void
    {
        $this->validate(['otp' => ['required', 'digits:'.config('otp.length')]]);

        $otp = EmailOtp::findActive($this->email, EmailOtp::PURPOSE_PASSWORD_RESET);

        if (! $otp || $otp->isExpired() || ! $otp->hasAttemptsLeft()) {
            $otp?->delete();
            $this->throwOtpError(__('That code is invalid or has expired. Please request a new one.'));
        }

        if (! $otp->matches($this->otp)) {
            $otp->recordFailedAttempt();

            // Burn the code the moment the attempt ceiling is reached.
            if (! $otp->hasAttemptsLeft()) {
                $otp->delete();
                $this->backToStartWith(__('Too many incorrect attempts. Please request a new code.'));
            }

            $this->throwOtpError(__('That code is incorrect. Please try again.'));
        }

        $otp->markVerified();
        $this->step = 3;
    }

    /**
     * STEP 3 — set the new password. The code must still be verified+fresh (checked
     * against the DB, not the client state). On success we wipe the code and kill
     * every existing session for that user.
     */
    public function resetPassword(): void
    {
        $this->validate([
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        $otp = EmailOtp::findActive($this->email, EmailOtp::PURPOSE_PASSWORD_RESET);

        if (! $otp || ! $otp->isVerifiedAndFresh()) {
            $this->backToStartWith(__('Your verification has expired. Please start again.'));
        }

        $user = User::where('email', Str::lower($this->email))->first();

        if (! $user) {
            $this->backToStartWith(__('Something went wrong. Please start again.'));
        }

        $user->forceFill([
            'password' => bcrypt($this->password),
            // Rotating the remember-token invalidates any "remember me" cookies.
            'remember_token' => Str::random(60),
        ])->save();

        // Invalidate any existing logins (database session driver stores user_id).
        DB::table('sessions')->where('user_id', $user->id)->delete();

        $otp->delete();

        session()->flash('status', __('Your password has been reset. Please log in.'));
        $this->redirect(route('login'), navigate: true);
    }

    public function startOver(): void
    {
        $this->reset(['otp', 'password', 'password_confirmation']);
        $this->step = 1;
    }

    // --- helpers -----------------------------------------------------------

    protected function ensureNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->sendKey(), config('otp.max_sends'))) {
            return;
        }

        $minutes = ceil(RateLimiter::availableIn($this->sendKey()) / 60);

        throw ValidationException::withMessages([
            'email' => __('Too many code requests. Please try again in :minutes minute(s).', ['minutes' => $minutes]),
        ]);
    }

    protected function sendKey(): string
    {
        return 'otp-send:reset:'.Str::lower($this->email);
    }

    protected function throwOtpError(string $message): never
    {
        throw ValidationException::withMessages(['otp' => $message]);
    }

    protected function backToStartWith(string $message): never
    {
        $this->reset(['otp', 'password', 'password_confirmation']);
        $this->step = 1;

        throw ValidationException::withMessages(['email' => $message]);
    }
};
