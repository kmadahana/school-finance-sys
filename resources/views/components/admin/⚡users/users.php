<?php

use App\Models\User;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Permission\Models\Role;

new
#[Layout('components.layouts.sidebar')]
class extends Component
{
    public bool $showCreate = false;

    public bool $showEdit = false;

    // Create form
    public string $name = '';

    public string $email = '';

    public string $role = '';

    // Edit-role form
    public ?int $editingId = null;

    public string $editRole = '';

    public function mount(): void
    {
        $this->guardAdmin();
    }

    #[Computed]
    public function users()
    {
        return User::with('roles')->orderBy('name')->get();
    }

    #[Computed]
    public function roles()
    {
        return Role::orderBy('name')->pluck('name');
    }

    /** Per-role usage vs cap, for annotating the role selects (e.g. "principal 1/1"). */
    #[Computed]
    public function roleUsage(): array
    {
        $usage = [];
        foreach ($this->roles as $role) {
            $usage[$role] = [
                'used' => User::role($role)->count(),
                'limit' => config("roles.limits.$role"), // null = unlimited
            ];
        }

        return $usage;
    }

    /**
     * Throw if a role is already at its configured capacity.
     * $exceptUserId lets an edit ignore the user already holding the role.
     */
    protected function assertRoleHasCapacity(string $role, string $field, ?int $exceptUserId = null): void
    {
        $limit = config("roles.limits.$role");

        if ($limit === null) {
            return; // unlimited
        }

        $held = User::role($role)
            ->when($exceptUserId, fn ($q) => $q->where('id', '!=', $exceptUserId))
            ->count();

        if ($held >= $limit) {
            throw ValidationException::withMessages([
                $field => trans_choice(
                    'Only :count user may hold the :role role at a time.|Only :count users may hold the :role role at a time.',
                    $limit,
                    ['count' => $limit, 'role' => str($role)->replace('_', ' ')],
                ),
            ]);
        }
    }

    /**
     * Create a user WITHOUT setting their password — the admin never types it.
     * A random password is stored and replaced when the user follows the setup link.
     */
    public function createUser(): void
    {
        $this->guardAdmin();

        $data = $this->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'role' => ['required', Rule::exists('roles', 'name')],
        ]);

        // Enforce role caps (e.g. only one principal) BEFORE creating the user.
        $this->assertRoleHasCapacity($data['role'], 'role');

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => bcrypt(Str::password(32)),
            // Admin-created and admin-vouched, so we treat the email as verified.
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $user->assignRole($data['role']);

        // Password-setup invite (reuses Laravel's password reset broker + link).
        Password::sendResetLink(['email' => $user->email]);

        $this->reset('name', 'email', 'role');
        $this->showCreate = false;
        session()->flash('status', "User created. A password-setup link was emailed to {$user->email}.");
    }

    public function openEdit(int $id): void
    {
        $this->guardAdmin();

        $user = User::findOrFail($id);
        $this->editingId = $user->id;
        $this->editRole = $user->getRoleNames()->first() ?? '';
        $this->showEdit = true;
    }

    public function updateRole(): void
    {
        $this->guardAdmin();

        $data = $this->validate(['editRole' => ['required', Rule::exists('roles', 'name')]]);
        $user = User::findOrFail($this->editingId);

        // Don't let an admin strip their own admin role and lock everyone out.
        if ($user->id === auth()->id() && $data['editRole'] !== 'admin') {
            throw ValidationException::withMessages([
                'editRole' => __('You cannot change your own admin role.'),
            ]);
        }

        // Enforce role caps, ignoring the user being edited (so re-saving their
        // existing role is always allowed).
        $this->assertRoleHasCapacity($data['editRole'], 'editRole', $user->id);

        $user->syncRoles([$data['editRole']]);

        $this->showEdit = false;
        session()->flash('status', "Role for {$user->name} updated to {$data['editRole']}.");
    }

    public function toggleActive(int $id): void
    {
        $this->guardAdmin();

        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            session()->flash('error', 'You cannot deactivate your own account.');

            return;
        }

        $user->update(['is_active' => ! $user->is_active]);
        session()->flash('status', "{$user->name} is now ".($user->is_active ? 'active' : 'deactivated').'.');
    }

    public function resendInvite(int $id): void
    {
        $this->guardAdmin();

        $user = User::findOrFail($id);
        Password::sendResetLink(['email' => $user->email]);
        session()->flash('status', "Password-setup link re-sent to {$user->email}.");
    }

    // Backend gate — enforced on mount AND every mutating action, not just the route.
    protected function guardAdmin(): void
    {
        abort_unless(auth()->user()?->hasRole('admin'), 403);
    }
};
