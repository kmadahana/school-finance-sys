<x-app-shell>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:heading size="xl">Audit log</flux:heading>
            <flux:text class="mt-1">Who did what, and when — every financial action is recorded here.</flux:text>
        </div>
        <flux:select wire:model.live="action" class="w-56" placeholder="All actions">
            <flux:select.option value="">All actions</flux:select.option>
            @foreach ($this->actions as $a)
                <flux:select.option value="{{ $a }}">{{ $a }}</flux:select.option>
            @endforeach
        </flux:select>
    </div>

    <flux:table class="mt-8">
        <flux:table.columns>
            <flux:table.column>When</flux:table.column>
            <flux:table.column>Who</flux:table.column>
            <flux:table.column>Action</flux:table.column>
            <flux:table.column>Detail</flux:table.column>
            <flux:table.column>IP</flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($this->logs as $log)
                <flux:table.row :key="$log->id">
                    <flux:table.cell>{{ $log->created_at?->format('d M Y H:i') }}</flux:table.cell>
                    <flux:table.cell variant="strong">{{ $log->user?->name ?? 'System / M-PESA' }}</flux:table.cell>
                    <flux:table.cell><flux:badge size="sm" color="blue">{{ $log->action }}</flux:badge></flux:table.cell>
                    <flux:table.cell>{{ $log->description }}</flux:table.cell>
                    <flux:table.cell><flux:text size="sm">{{ $log->ip_address ?? '—' }}</flux:text></flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row><flux:table.cell colspan="5"><flux:text>No audit entries yet.</flux:text></flux:table.cell></flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <div class="mt-4">{{ $this->logs->links() }}</div>
</x-app-shell>
