<x-app-shell>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:heading size="xl">Record income</flux:heading>
            <flux:text class="mt-1">Manually log bank, government, donation or cash receipts. M-PESA is captured automatically.</flux:text>
        </div>
        <flux:button href="{{ route('income.unmatched') }}" wire:navigate variant="ghost" icon="queue-list">Unmatched payments</flux:button>
    </div>

    @if (session('status'))
        <flux:callout variant="success" class="mt-6" icon="check-circle">{{ session('status') }}</flux:callout>
    @endif

    <div class="mt-8 grid gap-8 lg:grid-cols-5">
        {{-- Form --}}
        <flux:card class="lg:col-span-3">
            <form wire:submit="record" class="flex flex-col gap-6">
                <div class="grid gap-6 sm:grid-cols-2">
                    <flux:select wire:model="source" label="Source">
                        <flux:select.option value="bank">Bank deposit</flux:select.option>
                        <flux:select.option value="government">Government</flux:select.option>
                        <flux:select.option value="donation">Donation</flux:select.option>
                        <flux:select.option value="cash">Cash</flux:select.option>
                    </flux:select>

                    <flux:input wire:model="amount" label="Amount (KES)" type="number" step="0.01" min="1" placeholder="0.00" required />
                </div>

                <div class="grid gap-6 sm:grid-cols-2">
                    <flux:select wire:model="term_id" label="Term" placeholder="No term">
                        @foreach ($this->terms as $term)
                            <flux:select.option value="{{ $term->id }}">{{ $term->name }} {{ $term->year }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <flux:input wire:model="paid_at" label="Date received" type="date" required />
                </div>

                {{-- Optional: attribute this receipt to a student (e.g. a bank fee deposit) --}}
                <flux:field>
                    <flux:label badge="Optional">Student admission number</flux:label>
                    <flux:input wire:model.blur="admission_number" placeholder="e.g. ADM001" />
                    <flux:error name="admission_number" />
                    @if (filled($admission_number))
                        @if ($this->student)
                            <flux:text class="mt-1 text-sm text-emerald-600 dark:text-emerald-400">
                                ✓ {{ $this->student->name }} — current balance KES {{ number_format((float) $this->student->fee_balance, 2) }}
                            </flux:text>
                        @else
                            <flux:text class="mt-1 text-sm text-red-600 dark:text-red-400">No student with that admission number.</flux:text>
                        @endif
                    @endif
                </flux:field>

                <div class="grid gap-6 sm:grid-cols-2">
                    <flux:input wire:model="payer_name" label="Payer name" badge="Optional" placeholder="e.g. Ministry of Education" />
                    <flux:input wire:model="reference" label="Reference" badge="Optional" placeholder="Bank slip / cheque no." />
                </div>

                <flux:input wire:model="phone" label="Phone" badge="Optional" placeholder="07xx xxx xxx" />

                <div class="flex justify-end">
                    <flux:button type="submit" variant="primary">
                        <span wire:loading.remove wire:target="record">Record income</span>
                        <span wire:loading wire:target="record">Saving…</span>
                    </flux:button>
                </div>
            </form>
        </flux:card>

        {{-- Recent entries --}}
        <div class="lg:col-span-2">
            <flux:heading size="lg">Recent income</flux:heading>
            <flux:table class="mt-4">
                <flux:table.columns>
                    <flux:table.column>Source</flux:table.column>
                    <flux:table.column>For</flux:table.column>
                    <flux:table.column align="end">Amount</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($this->recent as $row)
                        <flux:table.row :key="$row->id">
                            <flux:table.cell>
                                <flux:badge size="sm" color="zinc">{{ $row->source->value }}</flux:badge>
                                @if ($row->status->value === 'unmatched')
                                    <flux:badge size="sm" color="amber">unmatched</flux:badge>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell>{{ $row->student?->name ?? ($row->payer_name ?? '—') }}</flux:table.cell>
                            <flux:table.cell align="end">{{ number_format((float) $row->amount, 2) }}</flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="3">No income recorded yet.</flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>
    </div>
</x-app-shell>
