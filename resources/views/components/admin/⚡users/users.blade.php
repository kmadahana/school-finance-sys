<x-app-shell>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <flux:heading size="xl">User management</flux:heading>
                <flux:text class="mt-1">Create logins, assign roles, and activate or deactivate accounts.</flux:text>
            </div>
            <flux:button wire:click="$set('showCreate', true)" variant="primary" icon="plus">New user</flux:button>
        </div>

        {{-- Flash messages --}}
        @if (session('status'))
            <flux:callout variant="success" class="mt-6" icon="check-circle">{{ session('status') }}</flux:callout>
        @endif
        @if (session('error'))
            <flux:callout variant="danger" class="mt-6" icon="exclamation-triangle">{{ session('error') }}</flux:callout>
        @endif

        {{-- Users table --}}
        <flux:table class="mt-8">
            <flux:table.columns>
                <flux:table.column>Name</flux:table.column>
                <flux:table.column>Email</flux:table.column>
                <flux:table.column>Role</flux:table.column>
                <flux:table.column>Status</flux:table.column>
                <flux:table.column>Actions</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @foreach ($this->users as $user)
                    <flux:table.row :key="$user->id">
                        <flux:table.cell variant="strong">
                            {{ $user->name }}
                            @if ($user->id === auth()->id())
                                <flux:badge size="sm" color="zinc" class="ml-1">You</flux:badge>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell>{{ $user->email }}</flux:table.cell>
                        <flux:table.cell>
                            @forelse ($user->getRoleNames() as $roleName)
                                <flux:badge size="sm" color="blue">{{ $roleName }}</flux:badge>
                            @empty
                                <flux:badge size="sm" color="zinc">no role</flux:badge>
                            @endforelse
                        </flux:table.cell>
                        <flux:table.cell>
                            @if ($user->is_active)
                                <flux:badge size="sm" color="emerald">Active</flux:badge>
                            @else
                                <flux:badge size="sm" color="red">Deactivated</flux:badge>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell>
                            <div class="flex items-center gap-1">
                                <flux:button wire:click="openEdit({{ $user->id }})" size="xs" variant="subtle">Role</flux:button>
                                <flux:button wire:click="resendInvite({{ $user->id }})" size="xs" variant="subtle">Resend invite</flux:button>
                                @if ($user->id !== auth()->id())
                                    @if ($user->is_active)
                                        <flux:button wire:click="toggleActive({{ $user->id }})" size="xs" variant="subtle">Deactivate</flux:button>
                                    @else
                                        <flux:button wire:click="toggleActive({{ $user->id }})" size="xs" variant="primary">Activate</flux:button>
                                    @endif
                                @endif
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>

    {{-- Create-user modal --}}
    <flux:modal wire:model="showCreate" class="md:w-96">
        <form wire:submit="createUser" class="flex flex-col gap-6">
            <div>
                <flux:heading size="lg">New user</flux:heading>
                <flux:text class="mt-1">They'll receive an email to set their own password.</flux:text>
            </div>

            <flux:input wire:model="name" label="Full name" placeholder="Jane Wanjiru" required />
            <flux:input wire:model="email" label="Email address" type="email" placeholder="you@example.com" required />
            <flux:select wire:model="role" label="Role" placeholder="Choose a role…">
                @foreach ($this->roles as $roleName)
                    @php
                        $u = $this->roleUsage[$roleName];
                        $label = $u['limit']
                            ? $roleName." ({$u['used']}/{$u['limit']}".($u['used'] >= $u['limit'] ? ' — full' : '').')'
                            : $roleName;
                    @endphp
                    <flux:select.option value="{{ $roleName }}">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:error name="role" />

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost">Cancel</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary">Create &amp; invite</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Edit-role modal --}}
    <flux:modal wire:model="showEdit" class="md:w-96">
        <form wire:submit="updateRole" class="flex flex-col gap-6">
            <flux:heading size="lg">Change role</flux:heading>

            <flux:select wire:model="editRole" label="Role" placeholder="Choose a role…">
                @foreach ($this->roles as $roleName)
                    @php
                        $u = $this->roleUsage[$roleName];
                        $label = $u['limit'] ? "{$roleName} ({$u['used']}/{$u['limit']})" : $roleName;
                    @endphp
                    <flux:select.option value="{{ $roleName }}">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:error name="editRole" />

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost">Cancel</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary">Save</flux:button>
            </div>
        </form>
    </flux:modal>
</x-app-shell>
