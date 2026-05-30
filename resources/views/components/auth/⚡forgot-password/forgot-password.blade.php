<x-auth-split heading="Forgot password?" subheading="Enter your email and we'll send you a link to reset it.">
    @if (session('status'))
        <flux:callout variant="success" class="mb-6" icon="check-circle">
            {{ session('status') }}
        </flux:callout>
    @endif

    <form wire:submit="sendResetLink" class="flex flex-col gap-6">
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
            <span wire:loading.remove wire:target="sendResetLink">Email password reset link</span>
            <span wire:loading wire:target="sendResetLink">Sending…</span>
        </flux:button>
    </form>

    <flux:text class="mt-6 text-center">
        {{-- Acts as a browser back button; falls back to /login if there's no history. --}}
        <flux:link
            href="{{ route('login') }}"
            x-on:click.prevent="window.history.length > 1 ? window.history.back() : window.location.assign('{{ route('login') }}')"
        >
            &larr; Back to log in
        </flux:link>
    </flux:text>
</x-auth-split>
