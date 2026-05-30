<x-app-shell>
    <flux:heading size="xl">Payroll</flux:heading>
    <flux:text class="mt-1">Generate monthly payment requests for staff. They then go through the normal approve → pay flow.</flux:text>

    @if (session('status'))
        <flux:callout variant="success" class="mt-6" icon="check-circle">{{ session('status') }}</flux:callout>
    @endif

    <flux:card class="mt-8">
        <form wire:submit="generatePayroll" class="flex flex-wrap items-end gap-4">
            <flux:input wire:model="period" label="Pay period" class="w-44" placeholder="e.g. May 2026" required />
            <flux:select wire:model="budget_id" label="Pay from budget" class="w-64" placeholder="Choose a budget…">
                @foreach ($this->budgets as $budget)
                    <flux:select.option value="{{ $budget->id }}">
                        {{ $budget->category }} ({{ $budget->term?->name }} {{ $budget->term?->year }}) — KES {{ number_format((float) $budget->remaining, 2) }} left
                    </flux:select.option>
                @endforeach
            </flux:select>
            <flux:error name="budget_id" />
            <flux:button type="submit" variant="primary" icon="bolt">Generate payroll</flux:button>
        </form>
    </flux:card>

    @php
        $payable = $this->staff;
        $totalMonthly = $payable->sum(fn ($s) => (float) $s->monthly_pay);
        $alreadyRun = $this->alreadyRun;
    @endphp

    <div class="mt-6 flex flex-wrap gap-4">
        <flux:card class="flex-1"><flux:text>Payable staff</flux:text><flux:heading size="lg" class="mt-1">{{ $payable->count() }}</flux:heading></flux:card>
        <flux:card class="flex-1"><flux:text>Monthly payroll cost</flux:text><flux:heading size="lg" class="mt-1">KES {{ number_format($totalMonthly, 2) }}</flux:heading></flux:card>
        <flux:card class="flex-1"><flux:text>Already run ({{ $period }})</flux:text><flux:heading size="lg" class="mt-1">{{ count($alreadyRun) }}</flux:heading></flux:card>
    </div>

    <div class="mt-6 overflow-x-auto">
        <flux:table>
            <flux:table.columns>
                <flux:table.column>Name</flux:table.column>
                <flux:table.column>Category</flux:table.column>
                <flux:table.column>Extra duty</flux:table.column>
                <flux:table.column align="end">Base</flux:table.column>
                <flux:table.column align="end">Allowance</flux:table.column>
                <flux:table.column align="end">Pay this period</flux:table.column>
                <flux:table.column>{{ $period }}</flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($payable as $s)
                    <flux:table.row :key="$s->id">
                        <flux:table.cell variant="strong">{{ $s->name }}</flux:table.cell>
                        <flux:table.cell><flux:badge size="sm" color="zinc">{{ str($s->category)->replace('_', ' ') }}</flux:badge></flux:table.cell>
                        <flux:table.cell>{{ $s->extra_duty ?? '—' }}</flux:table.cell>
                        <flux:table.cell align="end">{{ number_format((float) $s->base_salary, 2) }}</flux:table.cell>
                        <flux:table.cell align="end">{{ number_format((float) $s->allowance, 2) }}</flux:table.cell>
                        <flux:table.cell align="end" variant="strong">{{ number_format((float) $s->monthly_pay, 2) }}</flux:table.cell>
                        <flux:table.cell>
                            @if (in_array($s->id, $alreadyRun))
                                <flux:badge size="sm" color="emerald" icon="check">requested</flux:badge>
                            @else
                                <flux:text size="sm">—</flux:text>
                            @endif
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row><flux:table.cell colspan="7"><flux:text>No payable staff. Add staff with a salary or allowance first.</flux:text></flux:table.cell></flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>
</x-app-shell>
