@php
    use App\Models\Expense;
    use App\Models\Income;

    $user = auth()->user();

    // Count badges (only queried once per render).
    $unmatchedCount = Income::unmatched()->count();
    $pendingApprovals = Expense::pending()->count();

    /**
     * SINGLE SOURCE OF TRUTH for the nav. Each item: label, icon, route, roles, badge.
     * roles = [] means "any authenticated user". We only RENDER items the user may use —
     * but every route is still protected by its own middleware (hiding ≠ security).
     */
    $items = [
        ['label' => 'Dashboard',          'icon' => 'home',                      'route' => 'dashboard',        'roles' => []],
        ['label' => 'Income',             'icon' => 'banknotes',                 'route' => 'income.index',     'roles' => ['bursar', 'principal', 'deputy_principal']],
        ['label' => 'Unmatched Payments', 'icon' => 'inbox-arrow-down',          'route' => 'income.unmatched', 'roles' => ['bursar'], 'badge' => $unmatchedCount],
        ['label' => 'Expenses',           'icon' => 'credit-card',               'route' => 'expenses',         'roles' => ['bursar', 'principal', 'deputy_principal']],
        ['label' => 'Budgets',            'icon' => 'chart-pie',                 'route' => 'budgets',          'roles' => ['bursar', 'principal', 'deputy_principal']],
        ['label' => 'Students',           'icon' => 'academic-cap',              'route' => 'students',         'roles' => ['bursar', 'admin']],
        ['label' => 'Staff',              'icon' => 'user-group',                'route' => 'staff',            'roles' => ['admin', 'bursar']],
        ['label' => 'Payroll',            'icon' => 'currency-dollar',           'route' => 'payroll',          'roles' => ['bursar']],
        ['label' => 'Fee Structure',      'icon' => 'receipt-percent',           'route' => 'fee-structure',    'roles' => ['bursar']],
        ['label' => 'Reports',            'icon' => 'chart-bar',                 'route' => 'reports',          'roles' => ['bursar', 'principal', 'deputy_principal']],
        ['label' => 'Approvals',          'icon' => 'check-badge',               'route' => 'approvals',        'roles' => ['principal', 'deputy_principal'], 'badge' => $pendingApprovals],
        ['label' => 'User Management',    'icon' => 'users',                     'route' => 'admin.users',      'roles' => ['admin']],
        ['label' => 'Terms',              'icon' => 'calendar-days',             'route' => 'admin.terms',      'roles' => ['admin']],
        ['label' => 'Audit Log',          'icon' => 'clipboard-document-list',   'route' => 'audit-log',        'roles' => ['admin', 'principal']],
    ];

    $visible = collect($items)->filter(fn ($i) => empty($i['roles']) || $user?->hasAnyRole($i['roles']));

    $roleLabel = str($user?->getRoleNames()->first() ?? 'No role')->replace('_', ' ')->title();
    $initials = collect(explode(' ', trim($user?->name ?? '?')))
        ->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
@endphp

<flux:sidebar sticky stashable class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
    <flux:sidebar.toggle class="lg:hidden" icon="x-mark" />

    {{-- TOP: logo + school name, linking to the dashboard --}}
    <flux:sidebar.brand
        :href="route('dashboard')"
        name="{{ config('app.name') }}"
        class="px-1"
    >
        <x-slot name="logo">
            <div class="flex aspect-square size-8 items-center justify-center rounded-lg bg-emerald-600 text-white">
                <flux:icon.academic-cap variant="micro" />
            </div>
        </x-slot>
    </flux:sidebar.brand>

    {{-- MIDDLE: role-aware nav --}}
    <flux:navlist variant="outline">
        @foreach ($visible as $item)
            <flux:navlist.item
                :icon="$item['icon']"
                :href="route($item['route'])"
                :current="request()->routeIs($item['route'])"
                :badge="($item['badge'] ?? 0) > 0 ? (string) $item['badge'] : null"
                badge-color="amber"
                wire:navigate
            >{{ $item['label'] }}</flux:navlist.item>
        @endforeach
    </flux:navlist>

    <flux:spacer />

    {{-- BOTTOM: profile pinned to the bottom --}}
    <flux:dropdown position="top" align="start">
        <button type="button" class="flex w-full items-center gap-3 rounded-lg p-2 text-start transition hover:bg-zinc-200/70 dark:hover:bg-zinc-700/50">
            <flux:avatar size="sm" :src="$user?->avatar_url" :initials="$user?->avatar_url ? null : $initials" color="emerald" />
            <div class="min-w-0 flex-1">
                <div class="truncate text-sm font-medium text-zinc-800 dark:text-white">{{ $user?->name }}</div>
                <div class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $roleLabel }}</div>
            </div>
            <flux:icon.chevron-up-down class="size-4 shrink-0 text-zinc-400" />
        </button>

        <flux:menu>
            <flux:menu.item icon="user-circle" :href="route('profile')" wire:navigate>Profile</flux:menu.item>
            <flux:menu.item icon="cog-6-tooth" :href="route('settings')" wire:navigate>Settings</flux:menu.item>
            <flux:menu.separator />
            {{-- getElementById (not x-ref) so it works even if the menu is teleported. --}}
            <flux:menu.item icon="arrow-right-start-on-rectangle" x-on:click="document.getElementById('sidebar-logout').submit()">
                Log out
            </flux:menu.item>
        </flux:menu>
    </flux:dropdown>

    <form id="sidebar-logout" method="POST" action="{{ route('logout') }}" class="hidden">@csrf</form>
</flux:sidebar>
