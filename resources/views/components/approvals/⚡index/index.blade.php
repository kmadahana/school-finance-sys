<x-app-shell>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:heading size="xl">Approvals</flux:heading>
            <flux:text class="mt-1">Pending expense requests, grouped by category. You cannot approve your own request.</flux:text>
        </div>
        <flux:select wire:model.live="categoryFilter" class="w-52" placeholder="All categories">
            <flux:select.option value="">All categories</flux:select.option>
            @foreach ($this->categories as $cat)
                <flux:select.option value="{{ $cat }}">{{ $cat }}</flux:select.option>
            @endforeach
        </flux:select>
    </div>

    @if (session('status'))
        <flux:callout variant="success" class="mt-6" icon="check-circle">{{ session('status') }}</flux:callout>
    @endif
    @if (session('error'))
        <flux:callout variant="danger" class="mt-6" icon="exclamation-triangle">{{ session('error') }}</flux:callout>
    @endif

    <div class="mt-8 overflow-x-auto">
        <flux:table>
            <flux:table.columns>
                <flux:table.column>Category</flux:table.column>
                <flux:table.column>Payee</flux:table.column>
                <flux:table.column>Description</flux:table.column>
                <flux:table.column>Requested by</flux:table.column>
                <flux:table.column align="end">Amount</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @php($currentCategory = null)
                @forelse ($this->pending as $e)
                    @php($over = (float) $e->amount > (float) $e->budget->remaining)
                    @if ($e->budget?->category !== $currentCategory)
                        @php($currentCategory = $e->budget?->category)
                        <flux:table.row :key="'grp-'.$e->id">
                            <flux:table.cell colspan="6">
                                <flux:heading size="sm" class="text-emerald-700 dark:text-emerald-400">{{ $currentCategory ?? 'Uncategorised' }}</flux:heading>
                            </flux:table.cell>
                        </flux:table.row>
                    @endif
                    <flux:table.row :key="$e->id">
                        <flux:table.cell>{{ $e->budget->category }}</flux:table.cell>
                        <flux:table.cell>{{ $e->staff?->name ?? $e->payee_name }}</flux:table.cell>
                        <flux:table.cell>{{ $e->description }}</flux:table.cell>
                        <flux:table.cell>{{ $e->creator?->name }}</flux:table.cell>
                        <flux:table.cell align="end">
                            {{ number_format((float) $e->amount, 2) }}
                            @if ($over)<br><flux:badge size="sm" color="red">over budget</flux:badge>@endif
                        </flux:table.cell>
                        <flux:table.cell align="end">
                            <div class="flex justify-end gap-1">
                                @if ($e->created_by !== auth()->id())
                                    <flux:button wire:click="approve({{ $e->id }})" size="xs" variant="primary">Approve</flux:button>
                                    <flux:button wire:click="reject({{ $e->id }})" size="xs" variant="subtle">Reject</flux:button>
                                @else
                                    <flux:text size="sm" class="text-zinc-400">your request</flux:text>
                                @endif
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row><flux:table.cell colspan="6"><flux:text>🎉 Nothing pending — all caught up.</flux:text></flux:table.cell></flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>
</x-app-shell>
