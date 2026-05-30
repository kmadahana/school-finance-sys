<x-layouts.app title="Verify your email">
    <div class="mx-auto flex min-h-screen max-w-md flex-col items-center justify-center px-6 text-center">
        <x-brand class="mb-8" />

        <flux:heading size="xl">Verify your email</flux:heading>

        @if (auth()->user()?->hasVerifiedEmail())
            <flux:callout variant="success" class="mt-6 text-left" icon="check-circle">
                Your email address is already verified.
            </flux:callout>
            <flux:button href="{{ route('dashboard') }}" wire:navigate variant="primary" class="mt-6">
                Go to dashboard
            </flux:button>
        @else
            <flux:text class="mt-3">
                We sent a verification link to <strong>{{ auth()->user()?->email }}</strong>.
                Open it (in Mailpit during local development) to confirm your address.
            </flux:text>

            @if (session('status'))
                <flux:callout variant="success" class="mt-6 text-left" icon="check-circle">
                    {{ session('status') }}
                </flux:callout>
            @endif

            <div class="mt-6 flex items-center gap-3">
                <form method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <flux:button type="submit" variant="primary">Resend verification email</flux:button>
                </form>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <flux:button type="submit" variant="subtle">Log out</flux:button>
                </form>
            </div>
        @endif
    </div>
</x-layouts.app>
