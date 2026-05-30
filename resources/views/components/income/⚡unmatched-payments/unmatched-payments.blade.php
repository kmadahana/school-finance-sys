<x-app-shell>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:heading size="xl">Unmatched payments</flux:heading>
            <flux:text class="mt-1">M-PESA payments whose typed account matched no student. Assign each to the right student.</flux:text>
        </div>
        <flux:button href="{{ route('income.record') }}" wire:navigate variant="ghost" icon="plus">Record income</flux:button>
    </div>

    @if (session('status'))
        <flux:callout variant="success" class="mt-6" icon="check-circle">{{ session('status') }}</flux:callout>
    @endif

    <flux:table class="mt-8">
        <flux:table.columns>
            <flux:table.column>Received</flux:table.column>
            <flux:table.column>Payer</flux:table.column>
            <flux:table.column>Typed account</flux:table.column>
            <flux:table.column>Reference</flux:table.column>
            <flux:table.column align="end">Amount</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($this->payments as $payment)
                <flux:table.row :key="$payment->id">
                    <flux:table.cell>{{ $payment->paid_at?->format('d M Y') ?? '—' }}</flux:table.cell>
                    <flux:table.cell variant="strong">{{ $payment->payer_name ?? '—' }}<br><flux:text size="sm">{{ $payment->phone }}</flux:text></flux:table.cell>
                    <flux:table.cell><flux:badge size="sm" color="amber">{{ $payment->typed_admission_number ?? '—' }}</flux:badge></flux:table.cell>
                    <flux:table.cell>{{ $payment->reference ?? '—' }}</flux:table.cell>
                    <flux:table.cell align="end">{{ number_format((float) $payment->amount, 2) }}</flux:table.cell>
                    <flux:table.cell align="end">
                        <flux:button wire:click="openAssign({{ $payment->id }})" size="xs" variant="primary">Assign</flux:button>
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="6">
                        <flux:text>🎉 No unmatched payments — every shilling is accounted for.</flux:text>
                    </flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    {{-- Assign modal --}}
    <flux:modal wire:model="showAssign" class="md:w-96">
        <form wire:submit="assign" class="flex flex-col gap-6">
            <div>
                <flux:heading size="lg">Assign payment</flux:heading>
                <flux:text class="mt-1">Match this payment to the correct student.</flux:text>
            </div>

            <flux:field>
                <flux:label>Student admission number</flux:label>
                <flux:input wire:model.live.debounce.400ms="assignAdmission" placeholder="e.g. ADM001" />
                <flux:error name="assignAdmission" />
                @if (filled($assignAdmission))
                    @if ($this->student)
                        <flux:text class="mt-1 text-sm text-emerald-600 dark:text-emerald-400">✓ {{ $this->student->name }}</flux:text>
                    @else
                        <flux:text class="mt-1 text-sm text-red-600 dark:text-red-400">No match.</flux:text>
                    @endif
                @endif
            </flux:field>

            <flux:select wire:model="assignTermId" label="Term" placeholder="No term">
                @foreach ($this->terms as $term)
                    <flux:select.option value="{{ $term->id }}">{{ $term->name }} {{ $term->year }}</flux:select.option>
                @endforeach
            </flux:select>

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost">Cancel</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary">Assign payment</flux:button>
            </div>
        </form>
    </flux:modal>
</x-app-shell>
