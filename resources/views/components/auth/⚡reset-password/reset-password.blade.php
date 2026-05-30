<x-auth-split heading="Reset password" subheading="Choose a new password for your account.">
    <form wire:submit="resetPassword" class="flex flex-col gap-6">
        <flux:input
            wire:model="email"
            label="Email address"
            type="email"
            autocomplete="email"
            required
        />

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

    <flux:text class="mt-6 text-center">
        {{-- Acts as a browser back button; falls back to /login when opened directly
             from the email link (no history to go back to). --}}
        <flux:link
            href="{{ route('login') }}"
            x-on:click.prevent="window.history.length > 1 ? window.history.back() : window.location.assign('{{ route('login') }}')"
        >
            &larr; Back to log in
        </flux:link>
    </flux:text>
</x-auth-split>
