<x-app-shell>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:heading size="xl">Income</flux:heading>
            <flux:text class="mt-1">All money received. M-PESA fee payments show the student, payer and transaction code.</flux:text>
        </div>
        @role('bursar')
            <div class="flex items-center gap-2">
                <flux:button href="{{ route('income.unmatched') }}" wire:navigate variant="ghost" icon="inbox-arrow-down">Unmatched</flux:button>
                <flux:button href="{{ route('income.record') }}" wire:navigate variant="primary" icon="plus">Record income</flux:button>
            </div>
        @endrole
    </div>

    <div class="mt-6 w-56">
        <flux:select wire:model.live="source" placeholder="All sources">
            <flux:select.option value="">All sources</flux:select.option>
            <flux:select.option value="mpesa">M-PESA</flux:select.option>
            <flux:select.option value="bank">Bank</flux:select.option>
            <flux:select.option value="government">Government</flux:select.option>
            <flux:select.option value="donation">Donation</flux:select.option>
            <flux:select.option value="cash">Cash</flux:select.option>
        </flux:select>
    </div>

    <flux:table class="mt-6">
        <flux:table.columns>
            <flux:table.column>Received</flux:table.column>
            <flux:table.column>Source</flux:table.column>
            <flux:table.column>Student</flux:table.column>
            <flux:table.column>Received from</flux:table.column>
            <flux:table.column>Txn code</flux:table.column>
            <flux:table.column align="end">Amount</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($this->rows as $row)
                <flux:table.row :key="$row->id">
                    <flux:table.cell>{{ $row->paid_at?->format('d M Y') ?? $row->created_at->format('d M Y') }}</flux:table.cell>
                    <flux:table.cell>
                        <flux:badge size="sm" color="zinc">{{ $row->source->value }}</flux:badge>
                        @if ($row->status->value === 'unmatched')<flux:badge size="sm" color="amber">unmatched</flux:badge>@endif
                    </flux:table.cell>
                    <flux:table.cell>
                        @if ($row->student)
                            <span class="font-medium">{{ $row->student->name }}</span>
                            <flux:text size="sm">{{ $row->student->admission_number }}</flux:text>
                        @elseif ($row->typed_admission_number)
                            <flux:text size="sm" class="text-amber-600 dark:text-amber-400">typed: {{ $row->typed_admission_number }}</flux:text>
                        @else
                            <flux:text size="sm">—</flux:text>
                        @endif
                    </flux:table.cell>
                    <flux:table.cell>
                        {{ $row->payer_name ?? '—' }}
                        @if ($row->phone)<br><flux:text size="sm">{{ $row->phone }}</flux:text>@endif
                    </flux:table.cell>
                    <flux:table.cell>{{ $row->reference ?? '—' }}</flux:table.cell>
                    <flux:table.cell align="end">{{ number_format((float) $row->amount, 2) }}</flux:table.cell>
                    <flux:table.cell align="end">
                        @if ($row->student_id)
                            {{-- Fee payment → printable receipt (new tab). --}}
                            <flux:button :href="route('income.receipt', $row)" target="_blank" size="xs" variant="subtle" icon="printer">Receipt</flux:button>
                        @endif
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row><flux:table.cell colspan="7"><flux:text>No income recorded yet.</flux:text></flux:table.cell></flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <div class="mt-4">{{ $this->rows->links() }}</div>
</x-app-shell>
