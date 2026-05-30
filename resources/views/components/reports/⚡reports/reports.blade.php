<x-app-shell>
    <div class="flex items-center justify-between">
        <div>
            <flux:heading size="xl">Reports</flux:heading>
            <flux:text class="mt-1">Income by source, expenses by category, and per-student fee statements.</flux:text>
        </div>
        <flux:select wire:model.live="term_id" class="w-48" placeholder="All terms">
            <flux:select.option value="">All terms</flux:select.option>
            @foreach ($this->terms as $term)
                <flux:select.option value="{{ $term->id }}">{{ $term->name }} {{ $term->year }}</flux:select.option>
            @endforeach
        </flux:select>
    </div>

    <div class="mt-8 grid gap-8 lg:grid-cols-2">
        {{-- Income by source --}}
        <flux:card>
            <flux:heading size="lg">Income statement by source</flux:heading>
            <flux:table class="mt-4">
                <flux:table.columns>
                    <flux:table.column>Source</flux:table.column>
                    <flux:table.column align="end">Count</flux:table.column>
                    <flux:table.column align="end">Total</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($this->incomeBySource as $row)
                        <flux:table.row :key="$row->source">
                            <flux:table.cell><flux:badge size="sm" color="zinc">{{ $row->source }}</flux:badge></flux:table.cell>
                            <flux:table.cell align="end">{{ $row->count }}</flux:table.cell>
                            <flux:table.cell align="end">{{ number_format((float) $row->total, 2) }}</flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row><flux:table.cell colspan="3"><flux:text>No income for this term.</flux:text></flux:table.cell></flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
            <div class="mt-3 text-right font-semibold">Total: KES {{ number_format((float) $this->incomeBySource->sum('total'), 2) }}</div>
        </flux:card>

        {{-- Expenses by category --}}
        <flux:card>
            <flux:heading size="lg">Expense report by category</flux:heading>
            <flux:table class="mt-4">
                <flux:table.columns>
                    <flux:table.column>Category</flux:table.column>
                    <flux:table.column align="end">Allocated</flux:table.column>
                    <flux:table.column align="end">Spent</flux:table.column>
                    <flux:table.column align="end">Paid</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($this->expenseByCategory as $row)
                        <flux:table.row :key="$row['category']">
                            <flux:table.cell>{{ $row['category'] }}</flux:table.cell>
                            <flux:table.cell align="end">{{ number_format($row['allocated'], 2) }}</flux:table.cell>
                            <flux:table.cell align="end">{{ number_format($row['spent'], 2) }}</flux:table.cell>
                            <flux:table.cell align="end">{{ number_format($row['paid'], 2) }}</flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row><flux:table.cell colspan="4"><flux:text>No budgets for this term.</flux:text></flux:table.cell></flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </flux:card>
    </div>

    {{-- Per-student fee statement --}}
    <flux:card class="mt-8">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <flux:heading size="lg">Per-student fee statement</flux:heading>
            <flux:input wire:model.live.debounce.400ms="admission_number" placeholder="Admission no. e.g. ADM001" class="w-64" icon="magnifying-glass" />
        </div>

        @if (filled($admission_number) && ! $this->student)
            <flux:callout variant="warning" class="mt-4" icon="exclamation-triangle">No student with that admission number.</flux:callout>
        @elseif ($this->student)
            @php($s = $this->statement)
            <div class="mt-4 flex flex-wrap items-center gap-4">
                <div>
                    <flux:heading>{{ $this->student->name }}</flux:heading>
                    <flux:text size="sm">{{ $this->student->admission_number }} · {{ $this->student->form }}</flux:text>
                </div>
                <flux:spacer />
                <flux:badge size="lg" :color="$s['balance'] > 0 ? 'red' : 'emerald'">
                    Balance: KES {{ number_format($s['balance'], 2) }}
                </flux:badge>
            </div>

            <flux:table class="mt-4">
                <flux:table.columns>
                    <flux:table.column>Date</flux:table.column>
                    <flux:table.column>Detail</flux:table.column>
                    <flux:table.column align="end">Charge</flux:table.column>
                    <flux:table.column align="end">Payment</flux:table.column>
                    <flux:table.column align="end">Balance</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($s['entries'] as $e)
                        <flux:table.row>
                            <flux:table.cell>{{ \Illuminate\Support\Carbon::parse($e['date'])->format('d M Y') }}</flux:table.cell>
                            <flux:table.cell>{{ $e['desc'] }}</flux:table.cell>
                            <flux:table.cell align="end">{{ $e['debit'] ? number_format($e['debit'], 2) : '—' }}</flux:table.cell>
                            <flux:table.cell align="end">{{ $e['credit'] ? number_format($e['credit'], 2) : '—' }}</flux:table.cell>
                            <flux:table.cell align="end">{{ number_format($e['balance'], 2) }}</flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row><flux:table.cell colspan="5"><flux:text>No ledger entries for this term.</flux:text></flux:table.cell></flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
            <div class="mt-3 flex justify-end gap-6 text-sm">
                <span>Charged: <strong>{{ number_format($s['charged'], 2) }}</strong></span>
                <span>Paid: <strong>{{ number_format($s['paid'], 2) }}</strong></span>
            </div>
        @else
            <flux:text class="mt-4">Enter an admission number to view a student's statement.</flux:text>
        @endif
    </flux:card>
</x-app-shell>
