<x-app-shell>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:heading size="xl">Expenses</flux:heading>
            <flux:text class="mt-1">Request → approve (by a different user) → pay. Payouts are simulated in sandbox.</flux:text>
        </div>
        @role('bursar')
            <flux:button wire:click="openCreate" variant="primary" icon="plus">New request</flux:button>
        @endrole
    </div>

    @if (session('status'))
        <flux:callout variant="success" class="mt-6" icon="check-circle">{{ session('status') }}</flux:callout>
    @endif
    @if (session('error'))
        <flux:callout variant="danger" class="mt-6" icon="exclamation-triangle">{{ session('error') }}</flux:callout>
    @endif

    <flux:table class="mt-8">
        <flux:table.columns>
            <flux:table.column>Category</flux:table.column>
            <flux:table.column>Payee</flux:table.column>
            <flux:table.column>Description</flux:table.column>
            <flux:table.column align="end">Amount</flux:table.column>
            <flux:table.column>Status</flux:table.column>
            <flux:table.column>Requested / Approved</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($this->expenses as $expense)
                @php
                    $overBudget = $expense->status->value === 'pending'
                        && (float) $expense->amount > (float) $expense->budget->remaining;
                    $statusColor = ['pending' => 'amber', 'approved' => 'blue', 'paid' => 'emerald', 'rejected' => 'red'][$expense->status->value];
                @endphp
                <flux:table.row :key="$expense->id">
                    <flux:table.cell>{{ $expense->budget->category }}</flux:table.cell>
                    <flux:table.cell>{{ $expense->staff?->name ?? $expense->payee_name }}</flux:table.cell>
                    <flux:table.cell>{{ $expense->description }}</flux:table.cell>
                    <flux:table.cell align="end">
                        {{ number_format((float) $expense->amount, 2) }}
                        @if ($overBudget)<br><flux:badge size="sm" color="red">over budget</flux:badge>@endif
                    </flux:table.cell>
                    <flux:table.cell><flux:badge size="sm" :color="$statusColor">{{ $expense->status->value }}</flux:badge></flux:table.cell>
                    <flux:table.cell>
                        <flux:text size="sm">{{ $expense->creator?->name }}</flux:text>
                        @if ($expense->approver)<flux:text size="sm">✓ {{ $expense->approver->name }}</flux:text>@endif
                        @if ($expense->paid_reference)<flux:text size="sm" class="text-emerald-600 dark:text-emerald-400">{{ $expense->paid_reference }}</flux:text>@endif
                    </flux:table.cell>
                    <flux:table.cell align="end">
                        <div class="flex items-center justify-end gap-1">
                            {{-- Approve/reject: principal/deputy only, pending only, and never your own request. --}}
                            @if ($expense->status->value === 'pending')
                                @hasanyrole('principal|deputy_principal')
                                    @if ($expense->created_by !== auth()->id())
                                        <flux:button wire:click="approve({{ $expense->id }})" size="xs" variant="primary">Approve</flux:button>
                                        <flux:button wire:click="reject({{ $expense->id }})" size="xs" variant="subtle">Reject</flux:button>
                                    @else
                                        <flux:text size="sm" class="text-zinc-400">your request</flux:text>
                                    @endif
                                @endhasanyrole
                            @endif

                            @if ($expense->status->value === 'approved')
                                @role('bursar')
                                    <flux:button wire:click="markPaid({{ $expense->id }})" size="xs" variant="primary">Mark paid</flux:button>
                                @endrole
                            @endif
                        </div>
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row><flux:table.cell colspan="7"><flux:text>No expenses yet.</flux:text></flux:table.cell></flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    {{-- New request modal --}}
    <flux:modal wire:model="showCreate" class="md:w-[32rem]">
        <form wire:submit="createExpense" class="flex flex-col gap-6">
            <flux:heading size="lg">New expense request</flux:heading>

            <flux:select wire:model.live="budget_id" label="Budget" placeholder="Choose a budget…">
                @foreach ($this->budgets as $budget)
                    <flux:select.option value="{{ $budget->id }}">
                        {{ $budget->category }} ({{ $budget->term?->name }} {{ $budget->term?->year }}) — KES {{ number_format((float) $budget->remaining, 2) }} left
                    </flux:select.option>
                @endforeach
            </flux:select>
            <flux:error name="budget_id" />

            <div class="grid gap-6 sm:grid-cols-2">
                <flux:select wire:model.live="payee_type" label="Payee type">
                    <flux:select.option value="staff">Staff member</flux:select.option>
                    <flux:select.option value="vendor">Vendor / other</flux:select.option>
                </flux:select>

                @if ($payee_type === 'staff')
                    <flux:select wire:model="staff_id" label="Staff member" placeholder="Choose…">
                        @foreach ($this->staffMembers as $member)
                            <flux:select.option value="{{ $member->id }}">{{ $member->name }} ({{ str($member->category)->replace('_', ' ') }})</flux:select.option>
                        @endforeach
                    </flux:select>
                @else
                    <flux:input wire:model="payee_name" label="Payee name" placeholder="e.g. Acme Supplies" />
                @endif
            </div>
            <flux:error name="staff_id" />
            <flux:error name="payee_name" />

            <flux:input wire:model.live.debounce.400ms="amount" label="Amount (KES)" type="number" step="0.01" min="1" required />

            @if ($this->selectedBudget && filled($amount) && (float) $amount > (float) $this->selectedBudget->remaining)
                <flux:callout variant="warning" icon="exclamation-triangle">
                    This exceeds the <strong>{{ $this->selectedBudget->category }}</strong> remaining
                    (KES {{ number_format((float) $this->selectedBudget->remaining, 2) }}). You can still submit —
                    the approver will decide.
                </flux:callout>
            @endif

            <flux:input wire:model="description" label="Description" placeholder="What is this for?" required />

            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Submit request</flux:button>
            </div>
        </form>
    </flux:modal>
</x-app-shell>
