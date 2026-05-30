<x-auth-split theme="dark">
    <x-slot:stepper>
        <x-auth-stepper :steps="['Email', 'Code', 'Password']" :current="$step" />
    </x-slot:stepper>

    {{-- STEP 1 — email --}}
    @if ($step === 1)
        <flux:heading size="xl" class="mb-1">Reset your password</flux:heading>
        <flux:text class="mb-8">Enter your email and we'll send you a 6-digit code.</flux:text>

        <form wire:submit="sendCode" class="flex flex-col gap-6">
            <flux:input
                wire:model="email"
                label="Email address"
                type="email"
                placeholder="you@example.com"
                autocomplete="email"
                required
                autofocus
            />

            <flux:button type="submit" variant="primary" class="w-full">
                <span wire:loading.remove wire:target="sendCode">Send verification code</span>
                <span wire:loading wire:target="sendCode">Sending…</span>
            </flux:button>
        </form>
    @endif

    {{-- STEP 2 — code --}}
    @if ($step === 2)
        <flux:heading size="xl" class="mb-1">Enter your code</flux:heading>
        <flux:text class="mb-8">
            If an account exists for <strong>{{ $email }}</strong>, we've sent it a 6-digit code.
            It expires in {{ config('otp.ttl_minutes') }} minutes.
        </flux:text>

        <form wire:submit="verifyCode" class="flex flex-col gap-6">
            <flux:field>
                <flux:label>Verification code</flux:label>
                <flux:otp wire:model="otp" :length="config('otp.length')" />
                <flux:error name="otp" />
            </flux:field>

            <flux:button type="submit" variant="primary" class="w-full">
                <span wire:loading.remove wire:target="verifyCode">Verify code</span>
                <span wire:loading wire:target="verifyCode">Verifying…</span>
            </flux:button>

            <div class="flex items-center justify-between">
                <flux:link href="#" wire:click.prevent="resendCode" variant="subtle" class="text-sm">
                    Resend code
                </flux:link>
                <flux:link href="#" wire:click.prevent="startOver" variant="subtle" class="text-sm">
                    Use a different email
                </flux:link>
            </div>
        </form>
    @endif

    {{-- STEP 3 — new password --}}
    @if ($step === 3)
        <flux:heading size="xl" class="mb-1">Choose a new password</flux:heading>
        <flux:text class="mb-8">Your code is verified. Set a new password to finish.</flux:text>

        <form wire:submit="resetPassword" class="flex flex-col gap-6">
            <flux:input
                wire:model="password"
                label="New password"
                type="password"
                placeholder="Choose a strong password"
                autocomplete="new-password"
                viewable
                required
                autofocus
            />

            <flux:input
                wire:model="password_confirmation"
                label="Confirm new password"
                type="password"
                placeholder="Re-enter your password"
                autocomplete="new-password"
                viewable
                required
            />

            <flux:button type="submit" variant="primary" class="w-full">
                <span wire:loading.remove wire:target="resetPassword">Reset password</span>
                <span wire:loading wire:target="resetPassword">Resetting…</span>
            </flux:button>
        </form>
    @endif

    <flux:text class="mt-6 text-center">
        <flux:link href="{{ route('login') }}" wire:navigate>&larr; Back to log in</flux:link>
    </flux:text>
</x-auth-split>
