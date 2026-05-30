<x-app-shell>
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <flux:heading size="xl">Welcome, {{ auth()->user()->name }}.</flux:heading>
            <flux:text class="mt-1">
                @if ($this->term)
                    Current term: <strong>{{ $this->term->name }} {{ $this->term->year }}</strong>
                @else
                    No current term set.
                @endif
            </flux:text>
        </div>
        @if (auth()->user()->getRoleNames()->isNotEmpty())
            <flux:badge color="emerald">{{ str(auth()->user()->getRoleNames()->first())->replace('_', ' ')->title() }}</flux:badge>
        @endif
    </div>

    {{-- ADMIN overview (no money) --}}
    @role('admin')
        @php($a = $this->admin)
        <div class="mt-8 grid gap-4 sm:grid-cols-3">
            <flux:card><flux:text>Total users</flux:text><flux:heading size="lg" class="mt-1">{{ $a['users'] }}</flux:heading></flux:card>
            <flux:card><flux:text>Active</flux:text><flux:heading size="lg" class="mt-1">{{ $a['active'] }}</flux:heading></flux:card>
            <flux:card><flux:text>No role yet</flux:text><flux:heading size="lg" class="mt-1">{{ $a['unassigned'] }}</flux:heading></flux:card>
        </div>
        <flux:button href="{{ route('admin.users') }}" wire:navigate variant="primary" class="mt-6" icon="users">Manage users</flux:button>
    @endrole

    {{-- FINANCE overview --}}
    @hasanyrole('bursar|principal|deputy_principal')
        @php($f = $this->finance)

        <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <flux:card>
                <flux:text>Income</flux:text>
                <flux:heading size="lg" class="mt-1 text-emerald-600 dark:text-emerald-400">KES {{ number_format($f['income'], 2) }}</flux:heading>
            </flux:card>
            <flux:card>
                <flux:text>Expenses paid</flux:text>
                <flux:heading size="lg" class="mt-1 text-red-600 dark:text-red-400">KES {{ number_format($f['expenses_paid'], 2) }}</flux:heading>
            </flux:card>
            <flux:card>
                <flux:text>Net position</flux:text>
                <flux:heading size="lg" class="mt-1">KES {{ number_format($f['net'], 2) }}</flux:heading>
            </flux:card>
            <flux:card>
                <flux:text>Fee collection rate</flux:text>
                <flux:heading size="lg" class="mt-1">{{ $f['collection_rate'] }}%</flux:heading>
                <flux:text size="sm" class="mt-1">{{ number_format($f['fee_collected'], 0) }} / {{ number_format($f['fee_charged'], 0) }}</flux:text>
            </flux:card>
        </div>

        <div class="mt-4 grid gap-4 lg:grid-cols-3">
            <flux:card class="lg:col-span-2">
                <flux:heading size="lg">Budget status</flux:heading>
                <div class="mt-4 grid grid-cols-3 gap-4 text-center">
                    <div><flux:text size="sm">Allocated</flux:text><div class="mt-1 font-semibold">KES {{ number_format($f['budget_allocated'], 2) }}</div></div>
                    <div><flux:text size="sm">Spent</flux:text><div class="mt-1 font-semibold">KES {{ number_format($f['budget_spent'], 2) }}</div></div>
                    <div><flux:text size="sm">Remaining</flux:text><div class="mt-1 font-semibold {{ $f['budget_remaining'] < 0 ? 'text-red-600 dark:text-red-400' : '' }}">KES {{ number_format($f['budget_remaining'], 2) }}</div></div>
                </div>
            </flux:card>

            <div class="flex flex-col gap-4">
                @role('bursar')
                    <flux:callout :variant="$f['unmatched'] > 0 ? 'warning' : 'secondary'" icon="inbox-arrow-down">
                        <flux:callout.heading>{{ $f['unmatched'] }} unmatched</flux:callout.heading>
                        <x-slot name="actions"><flux:button href="{{ route('income.unmatched') }}" wire:navigate size="sm" variant="primary">Resolve</flux:button></x-slot>
                    </flux:callout>
                @endrole
                @hasanyrole('principal|deputy_principal')
                    <flux:callout :variant="$f['pending_approvals'] > 0 ? 'warning' : 'secondary'" icon="check-badge">
                        <flux:callout.heading>{{ $f['pending_approvals'] }} pending approvals</flux:callout.heading>
                        <x-slot name="actions"><flux:button href="{{ route('expenses') }}" wire:navigate size="sm" variant="primary">Review</flux:button></x-slot>
                    </flux:callout>
                @endhasanyrole
                <flux:button href="{{ route('reports') }}" wire:navigate variant="ghost" icon="chart-bar">View reports</flux:button>
            </div>
        </div>
    @endhasanyrole

    {{-- No role yet --}}
    @if (auth()->user()->getRoleNames()->isEmpty())
        <flux:callout variant="secondary" class="mt-8" icon="information-circle">
            <flux:callout.heading>No role assigned yet</flux:callout.heading>
            <flux:callout.text>An administrator will grant you access to the relevant finance tools.</flux:callout.text>
        </flux:callout>
    @endif
</x-app-shell>
