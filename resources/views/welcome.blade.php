<x-layouts.app :title="config('app.name')">
    <div class="relative isolate min-h-screen overflow-hidden">
        {{-- Background wash --}}
        <div class="absolute inset-0 -z-10 bg-gradient-to-b from-emerald-50 to-white dark:from-zinc-900 dark:to-zinc-950"></div>

        {{-- Top navigation --}}
        <header class="mx-auto flex max-w-6xl items-center justify-between px-6 py-6">
            <x-brand />

            <nav class="flex items-center gap-3">
                @auth
                    <flux:button href="{{ route('dashboard') }}" wire:navigate variant="primary" size="sm">
                        Dashboard
                    </flux:button>
                @else
                    <flux:button href="{{ route('login') }}" wire:navigate variant="primary" size="sm">
                        Log in
                    </flux:button>
                @endauth
            </nav>
        </header>

        {{-- Hero --}}
        <main class="mx-auto flex max-w-6xl flex-col items-center px-6 py-24 text-center lg:py-32">
            <flux:badge color="emerald" size="sm" class="mb-6">School Finance Management</flux:badge>

            <flux:heading size="xl" class="max-w-3xl !text-4xl !leading-tight sm:!text-5xl lg:!text-6xl">
                Every shilling, accounted for.
            </flux:heading>

            <flux:text class="mt-6 max-w-2xl text-lg">
                Collect fees, track budgets and report with confidence. {{ config('app.name') }}
                brings M-PESA payments, the ledger and approvals into one transparent system.
            </flux:text>

            <div class="mt-10 flex flex-col gap-3 sm:flex-row">
                @auth
                    <flux:button href="{{ route('dashboard') }}" wire:navigate variant="primary">
                        Go to dashboard
                    </flux:button>
                @else
                    <flux:button href="{{ route('login') }}" wire:navigate variant="primary">
                        Log in
                    </flux:button>
                @endauth
            </div>

            @guest
                <flux:text class="mt-4 text-sm text-zinc-500 dark:text-zinc-400">
                    Accounts are issued by your school administrator.
                </flux:text>
            @endguest

            {{-- Feature strip --}}
            <div class="mt-24 grid w-full gap-6 text-left sm:grid-cols-3">
                @foreach ([
                    ['banknotes', 'Fee collection', 'Record income from M-PESA, bank, government and donations into one ledger.'],
                    ['chart-bar', 'Budgets & reports', 'Allocate budgets per term and category, then see spent vs. remaining at a glance.'],
                    ['shield-check', 'Built-in controls', 'Separation of duties on approvals and an append-only audit trail by design.'],
                ] as [$icon, $heading, $body])
                    <flux:card class="flex flex-col gap-3">
                        <span class="flex size-10 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                            <flux:icon :icon="$icon" />
                        </span>
                        <flux:heading size="lg">{{ $heading }}</flux:heading>
                        <flux:text>{{ $body }}</flux:text>
                    </flux:card>
                @endforeach
            </div>
        </main>
    </div>
</x-layouts.app>
