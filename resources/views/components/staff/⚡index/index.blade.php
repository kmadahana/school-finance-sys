<x-app-shell>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:heading size="xl">Staff &amp; payroll</flux:heading>
            <flux:text class="mt-1">Payees (no login). TSC teachers have base salary 0 — the school only pays their extra-duty allowance.</flux:text>
        </div>
        <flux:button wire:click="openCreate" variant="primary" icon="plus">Add staff</flux:button>
    </div>

    @if (session('status'))
        <flux:callout variant="success" class="mt-6" icon="check-circle">{{ session('status') }}</flux:callout>
    @endif

    <div class="mt-6 overflow-x-auto">
        <flux:table>
            <flux:table.columns>
                <flux:table.column>Name</flux:table.column>
                <flux:table.column>Category</flux:table.column>
                <flux:table.column>Extra duty</flux:table.column>
                <flux:table.column align="end">Base salary</flux:table.column>
                <flux:table.column align="end">Allowance</flux:table.column>
                <flux:table.column align="end">School pays</flux:table.column>
                <flux:table.column>Status</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($this->members as $s)
                    <flux:table.row :key="$s->id">
                        <flux:table.cell variant="strong">{{ $s->name }}<br><flux:text size="sm">{{ $s->phone }}</flux:text></flux:table.cell>
                        <flux:table.cell><flux:badge size="sm" color="zinc">{{ str($s->category)->replace('_', ' ') }}</flux:badge></flux:table.cell>
                        <flux:table.cell>{{ $s->extra_duty ?? '—' }}</flux:table.cell>
                        <flux:table.cell align="end">{{ number_format((float) $s->base_salary, 2) }}</flux:table.cell>
                        <flux:table.cell align="end">{{ number_format((float) $s->allowance, 2) }}</flux:table.cell>
                        <flux:table.cell align="end" variant="strong">{{ number_format((float) $s->monthly_pay, 2) }}</flux:table.cell>
                        <flux:table.cell><flux:badge size="sm" :color="$s->is_active ? 'emerald' : 'zinc'">{{ $s->is_active ? 'active' : 'inactive' }}</flux:badge></flux:table.cell>
                        <flux:table.cell align="end">
                            <div class="flex justify-end gap-1">
                                <flux:button wire:click="openEdit({{ $s->id }})" size="xs" variant="subtle">Edit</flux:button>
                                <flux:button wire:click="toggleActive({{ $s->id }})" size="xs" variant="subtle">{{ $s->is_active ? 'Deactivate' : 'Activate' }}</flux:button>
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row><flux:table.cell colspan="8"><flux:text>No staff yet.</flux:text></flux:table.cell></flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <flux:modal wire:model="showForm" class="w-full md:w-[32rem]">
        <form wire:submit="save" class="flex flex-col gap-6">
            <flux:heading size="lg">{{ $editingId ? 'Edit staff' : 'Add staff' }}</flux:heading>
            <flux:input wire:model="name" label="Full name" required />
            <div class="grid gap-6 sm:grid-cols-2">
                <flux:select wire:model="category" label="Category">
                    @foreach (\App\Models\Staff::CATEGORIES as $c)
                        <flux:select.option value="{{ $c }}">{{ str($c)->replace('_', ' ')->title() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="phone" label="Phone" badge="Optional" placeholder="2547XXXXXXXX" />
            </div>
            <div class="grid gap-6 sm:grid-cols-2">
                <flux:input wire:model="base_salary" label="Base salary (KES)" type="number" step="0.01" min="0" required />
                <flux:input wire:model="id_number" label="ID number" badge="Optional" />
            </div>
            <flux:separator text="Extra school duty (optional)" />
            <div class="grid gap-6 sm:grid-cols-2">
                <flux:input wire:model="extra_duty" label="Extra duty" placeholder="e.g. Boarding Master" badge="Optional" />
                <flux:input wire:model="allowance" label="Allowance (KES)" type="number" step="0.01" min="0" required />
            </div>
            <flux:checkbox wire:model="is_active" label="Active" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Save</flux:button>
            </div>
        </form>
    </flux:modal>
</x-app-shell>
