<?php

namespace Tests\Feature;

use App\Mail\OtpCodeMail;
use App\Models\EmailOtp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class OtpFlowTest extends TestCase
{
    use RefreshDatabase;

    private function verifiedUser(string $email = 'bob@example.com'): User
    {
        $user = User::create([
            'name' => 'Bursar Bob',
            'email' => $email,
            'password' => Hash::make('OldPassword!1'),
        ]);
        // email_verified_at isn't mass-assignable on User; mark it the proper way.
        $user->markEmailAsVerified();

        return $user;
    }

    private function lastCode(): string
    {
        return Mail::sent(OtpCodeMail::class)->last()->code;
    }

    public function test_unknown_email_advances_but_issues_no_code(): void
    {
        Mail::fake();

        Livewire::test('auth.password-reset-otp')
            ->set('email', 'ghost@nowhere.com')
            ->call('sendCode')
            ->assertSet('step', 2);

        $this->assertNull(EmailOtp::findActive('ghost@nowhere.com', EmailOtp::PURPOSE_PASSWORD_RESET));
        Mail::assertNothingSent();
    }

    public function test_real_email_stores_only_a_hash(): void
    {
        Mail::fake();
        $this->verifiedUser();

        Livewire::test('auth.password-reset-otp')->set('email', 'bob@example.com')->call('sendCode');

        $row = EmailOtp::findActive('bob@example.com', EmailOtp::PURPOSE_PASSWORD_RESET);
        $this->assertNotNull($row);
        $this->assertStringStartsWith('$2y$', $row->otp_hash);
        $this->assertStringNotContainsString($this->lastCode(), $row->otp_hash);
    }

    public function test_code_is_invalidated_after_five_wrong_attempts(): void
    {
        Mail::fake();
        $this->verifiedUser();

        $c = Livewire::test('auth.password-reset-otp')->set('email', 'bob@example.com')->call('sendCode');
        for ($i = 0; $i < 5; $i++) {
            $c->set('otp', '000000')->call('verifyCode');
        }

        $this->assertNull(EmailOtp::findActive('bob@example.com', EmailOtp::PURPOSE_PASSWORD_RESET));
    }

    public function test_expired_code_is_rejected(): void
    {
        Mail::fake();
        $this->verifiedUser();

        $c = Livewire::test('auth.password-reset-otp')->set('email', 'bob@example.com')->call('sendCode');
        $code = $this->lastCode();
        EmailOtp::findActive('bob@example.com', EmailOtp::PURPOSE_PASSWORD_RESET)
            ->forceFill(['expires_at' => now()->subMinute()])->save();

        $c->set('otp', $code)->call('verifyCode')->assertHasErrors('otp')->assertSet('step', 2);
    }

    public function test_happy_path_resets_password_and_kills_sessions(): void
    {
        Mail::fake();
        $user = $this->verifiedUser();
        DB::table('sessions')->insert([
            'id' => 'sess-bob', 'user_id' => $user->id, 'ip_address' => '127.0.0.1',
            'user_agent' => 'x', 'payload' => 'x', 'last_activity' => time(),
        ]);

        $c = Livewire::test('auth.password-reset-otp')->set('email', 'bob@example.com')->call('sendCode');
        $c->set('otp', $this->lastCode())->call('verifyCode')->assertSet('step', 3);
        $c->set('password', 'BrandNewPass!9')->set('password_confirmation', 'BrandNewPass!9')
            ->call('resetPassword')->assertRedirect(route('login'));

        $user->refresh();
        $this->assertTrue(Hash::check('BrandNewPass!9', $user->password));
        $this->assertNull(EmailOtp::findActive('bob@example.com', EmailOtp::PURPOSE_PASSWORD_RESET));
        $this->assertSame(0, DB::table('sessions')->where('user_id', $user->id)->count());
    }

    public function test_cannot_skip_to_step_three_without_verified_code(): void
    {
        $user = $this->verifiedUser();
        EmailOtp::issue('bob@example.com', EmailOtp::PURPOSE_PASSWORD_RESET); // fresh, NOT verified

        Livewire::test('auth.password-reset-otp')
            ->set('email', 'bob@example.com')
            ->set('step', 3)
            ->set('password', 'Hacker!123')->set('password_confirmation', 'Hacker!123')
            ->call('resetPassword')
            ->assertSet('step', 1);

        $this->assertTrue(Hash::check('OldPassword!1', $user->fresh()->password));
    }

    public function test_send_is_rate_limited_after_three(): void
    {
        Mail::fake();
        $this->verifiedUser('rl@example.com');
        RateLimiter::clear('otp-send:password_reset:rl@example.com');

        $c = Livewire::test('auth.password-reset-otp')->set('email', 'rl@example.com');
        $c->call('sendCode')->call('sendCode')->call('sendCode');
        $c->call('sendCode')->assertHasErrors('email');
    }
}
