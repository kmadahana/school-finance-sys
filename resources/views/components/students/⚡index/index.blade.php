<x-app-shell>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:heading size="xl">Students</flux:heading>
            <flux:text class="mt-1">Manage the student roster and see fee balances.</flux:text>
        </div>
        <flux:button wire:click="openCreate" variant="primary" icon="plus">Add student</flux:button>
    </div>

    @if (session('status'))
        <flux:callout variant="success" class="mt-6" icon="check-circle">{{ session('status') }}</flux:callout>
    @endif

    <div class="mt-6 flex flex-wrap items-end gap-3">
        <flux:input wire:model.live.debounce.300ms="search" placeholder="Search name or admission no…" icon="magnifying-glass" class="w-full sm:w-64" />

        <flux:select wire:model.live="formFilter" label="Class" class="w-40" placeholder="All classes">
            <flux:select.option value="">All classes</flux:select.option>
            @foreach (['Form 1', 'Form 2', 'Form 3', 'Form 4'] as $f)
                <flux:select.option value="{{ $f }}">{{ $f }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:radio.group wire:model.live="grouping" variant="segmented" label="View">
            <flux:radio value="class" icon="rectangle-group">Group by class</flux:radio>
            <flux:radio value="admission" icon="bars-arrow-down">Admission no.</flux:radio>
        </flux:radio.group>
    </div>

    <div class="mt-6 overflow-x-auto">
        <flux:table>
            <flux:table.columns>
                <flux:table.column>Adm. no</flux:table.column>
                <flux:table.column>Name</flux:table.column>
                <flux:table.column>Form</flux:table.column>
                <flux:table.column>Stream</flux:table.column>
                <flux:table.column align="end">Balance</flux:table.column>
                <flux:table.column>Status</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @php($currentClass = null)
                @forelse ($this->rows as $s)
                    @if ($grouping === 'class' && $s->form !== $currentClass)
                        @php($currentClass = $s->form)
                        <flux:table.row :key="'grp-'.$s->id">
                            <flux:table.cell colspan="7">
                                <flux:heading size="sm" class="text-emerald-700 dark:text-emerald-400">{{ $currentClass ?? 'Unassigned class' }}</flux:heading>
                            </flux:table.cell>
                        </flux:table.row>
                    @endif
                    <flux:table.row :key="$s->id">
                        <flux:table.cell variant="strong">{{ $s->admission_number }}</flux:table.cell>
                        <flux:table.cell>{{ $s->name }}</flux:table.cell>
                        <flux:table.cell>{{ $s->form }}</flux:table.cell>
                        <flux:table.cell>{{ $s->stream ?? '—' }}</flux:table.cell>
                        <flux:table.cell align="end">{{ number_format((float) $s->fee_balance, 2) }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:badge size="sm" :color="$s->is_active ? 'emerald' : 'zinc'">{{ $s->is_active ? 'active' : 'inactive' }}</flux:badge>
                        </flux:table.cell>
                        <flux:table.cell align="end">
                            <div class="flex justify-end gap-1">
                                <flux:button wire:click="openEdit({{ $s->id }})" size="xs" variant="subtle">Edit</flux:button>
                                <flux:button wire:click="toggleActive({{ $s->id }})" size="xs" variant="subtle">{{ $s->is_active ? 'Deactivate' : 'Activate' }}</flux:button>
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row><flux:table.cell colspan="7"><flux:text>No students found.</flux:text></flux:table.cell></flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <div class="mt-4">{{ $this->rows->links() }}</div>

    {{-- Create / edit modal --}}
    <flux:modal wire:model="showForm" class="w-full md:w-[32rem]">
        <form wire:submit="save" class="flex flex-col gap-6">
            <flux:heading size="lg">{{ $editingId ? 'Edit student' : 'Add student' }}</flux:heading>
            <div class="grid gap-6 sm:grid-cols-2">
                <flux:input wire:model="admission_number" label="Admission no." required />
                <flux:select wire:model="form" label="Form">
                    @foreach (['Form 1', 'Form 2', 'Form 3', 'Form 4'] as $f)
                        <flux:select.option value="{{ $f }}">{{ $f }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <flux:error name="admission_number" />
            <flux:input wire:model="name" label="Full name" required />
            <div class="grid gap-6 sm:grid-cols-2">
                <flux:input wire:model="stream" label="Stream" badge="Optional" />
                <flux:input wire:model="guardian_phone" label="Guardian phone" badge="Optional" />
            </div>
            <flux:input wire:model="guardian_name" label="Guardian name" badge="Optional" />
            <flux:checkbox wire:model="is_active" label="Active" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Save</flux:button>
            </div>
        </form>
    </flux:modal>
</x-app-shell>
