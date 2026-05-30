<x-app-shell>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:heading size="xl">Fee structure</flux:heading>
            <flux:text class="mt-1">Define fee items per term and form, then generate charges for students.</flux:text>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <flux:select wire:model.live="term_id" class="w-44">
                @foreach ($this->terms as $term)
                    <flux:select.option value="{{ $term->id }}">{{ $term->name }} {{ $term->year }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:button wire:click="openCreate" variant="primary" icon="plus">Add item</flux:button>
            <flux:button
                wire:click="generateCharges"
                wire:confirm="Generate charges for all matching active students? Existing charges are skipped."
                variant="filled" icon="bolt"
            >Generate charges</flux:button>
        </div>
    </div>

    @if (session('status'))
        <flux:callout variant="success" class="mt-6" icon="check-circle">{{ session('status') }}</flux:callout>
    @endif

    <div class="mt-6 overflow-x-auto">
        <flux:table>
            <flux:table.columns>
                <flux:table.column>Applies to</flux:table.column>
                <flux:table.column>Item</flux:table.column>
                <flux:table.column align="end">Amount</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($this->structures as $fs)
                    <flux:table.row :key="$fs->id">
                        <flux:table.cell>{{ $fs->form ?? 'All forms' }}</flux:table.cell>
                        <flux:table.cell variant="strong">{{ $fs->name }}</flux:table.cell>
                        <flux:table.cell align="end">{{ number_format((float) $fs->amount, 2) }}</flux:table.cell>
                        <flux:table.cell align="end">
                            <flux:button wire:click="openEdit({{ $fs->id }})" size="xs" variant="subtle">Edit</flux:button>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row><flux:table.cell colspan="4"><flux:text>No fee items for this term yet.</flux:text></flux:table.cell></flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <flux:modal wire:model="showForm" class="w-full md:w-96">
        <form wire:submit="save" class="flex flex-col gap-6">
            <flux:heading size="lg">{{ $editingId ? 'Edit fee item' : 'Add fee item' }}</flux:heading>
            <flux:select wire:model="struct_form" label="Applies to" placeholder="All forms">
                <flux:select.option value="">All forms</flux:select.option>
                @foreach (['Form 1', 'Form 2', 'Form 3', 'Form 4'] as $f)
                    <flux:select.option value="{{ $f }}">{{ $f }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:input wire:model="name" label="Item name" placeholder="e.g. Tuition, Boarding" required />
            <flux:input wire:model="amount" label="Amount (KES)" type="number" step="0.01" min="0" required />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Save</flux:button>
            </div>
        </form>
    </flux:modal>
</x-app-shell>
