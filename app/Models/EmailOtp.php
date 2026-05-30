<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class EmailOtp extends Model
{
    public const PURPOSE_REGISTRATION = 'registration';

    public const PURPOSE_PASSWORD_RESET = 'password_reset';

    protected $fillable = [
        'email', 'purpose', 'otp_hash', 'expires_at', 'attempts', 'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }

    /**
     * Issue a fresh code for an email+purpose, replacing any existing one.
     * Returns the PLAINTEXT code to email — only its hash is ever persisted.
     */
    public static function issue(string $email, string $purpose): string
    {
        $max = (10 ** config('otp.length')) - 1;
        $code = str_pad((string) random_int(0, $max), config('otp.length'), '0', STR_PAD_LEFT);

        static::updateOrCreate(
            ['email' => Str::lower($email), 'purpose' => $purpose],
            [
                'otp_hash' => Hash::make($code),
                'expires_at' => now()->addMinutes(config('otp.ttl_minutes')),
                'attempts' => 0,
                'verified_at' => null,
            ],
        );

        return $code;
    }

    public static function findActive(string $email, string $purpose): ?self
    {
        return static::where('email', Str::lower($email))->where('purpose', $purpose)->first();
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function hasAttemptsLeft(): bool
    {
        return $this->attempts < config('otp.max_attempts');
    }

    public function matches(string $code): bool
    {
        return Hash::check($code, $this->otp_hash);
    }

    public function recordFailedAttempt(): void
    {
        $this->increment('attempts');
    }

    public function markVerified(): void
    {
        $this->forceFill(['verified_at' => now()])->save();
    }

    // Gates the final password-reset step: the code must have been verified and
    // still be within its TTL. Checked server-side so a spoofed step can't skip it.
    public function isVerifiedAndFresh(): bool
    {
        return $this->verified_at !== null && ! $this->isExpired();
    }
}
