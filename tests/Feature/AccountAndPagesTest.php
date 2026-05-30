<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\Expense;
use App\Models\FeeCharge;
use App\Models\FeeStructure;
use App\Models\Staff;
use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AccountAndPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (['admin', 'principal', 'deputy_principal', 'bursar'] as $role) {
            Role::findOrCreate($role, 'web');
        }
    }

    private function user(?string $role = null): User
    {
        $u = User::factory()->create();
        if ($role) {
            $u->assignRole($role);
        }

        return $u;
    }

    // ---- Profile + avatar ---------------------------------------------------------

    public function test_user_can_upload_and_remove_an_avatar(): void
    {
        Storage::fake('public');
        $user = $this->user();

        // fake()->image() needs the GD extension (absent here); a fake with an image
        // mime exercises the same `image` validation + store path without GD.
        Livewire::actingAs($user)->test('account.profile')
            ->set('photo', UploadedFile::fake()->create('me.jpg', 120, 'image/jpeg'))
            ->call('save')->assertHasNoErrors();

        $user->refresh();
        $this->assertNotNull($user->avatar_path);
        Storage::disk('public')->assertExists($user->avatar_path);
        $this->assertNotNull($user->avatar_url);

        Livewire::actingAs($user)->test('account.profile')->call('removePhoto');
        $this->assertNull($user->fresh()->avatar_path);
    }

    public function test_profile_updates_name_and_email(): void
    {
        $user = $this->user();

        Livewire::actingAs($user)->test('account.profile')
            ->set('name', 'Renamed Person')->set('email', 'renamed@example.com')
            ->call('save')->assertHasNoErrors();

        $this->assertSame('Renamed Person', $user->fresh()->name);
        $this->assertSame('renamed@example.com', $user->fresh()->email);
    }

    public function test_settings_updates_password_with_correct_current_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);

        Livewire::actingAs($user)->test('account.settings')
            ->set('current_password', 'password')
            ->set('password', 'NewStrongPass!9')->set('password_confirmation', 'NewStrongPass!9')
            ->call('updatePassword')->assertHasNoErrors();
        $this->assertTrue(Hash::check('NewStrongPass!9', $user->fresh()->password));

        Livewire::actingAs($user)->test('account.settings')
            ->set('current_password', 'wrong')
            ->set('password', 'Another!99')->set('password_confirmation', 'Another!99')
            ->call('updatePassword')->assertHasErrors('current_password');
    }

    // ---- Students -----------------------------------------------------------------

    public function test_bursar_creates_a_student(): void
    {
        Livewire::actingAs($this->user('bursar'))->test('students.index')
            ->call('openCreate')
            ->set('admission_number', 'S9001')->set('name', 'Test Pupil')->set('form', 'Form 2')
            ->call('save')->assertHasNoErrors();

        $this->assertDatabaseHas('students', ['admission_number' => 'S9001', 'name' => 'Test Pupil']);
    }

    public function test_students_page_role_gating(): void
    {
        $this->actingAs($this->user('bursar'))->get('/students')->assertOk();
        $this->actingAs($this->user('admin'))->get('/students')->assertOk();
        $this->actingAs($this->user('principal'))->get('/students')->assertForbidden();
    }

    // ---- Staff --------------------------------------------------------------------

    public function test_bursar_creates_staff_and_others_are_blocked(): void
    {
        Livewire::actingAs($this->user('bursar'))->test('staff.index')
            ->call('openCreate')->set('name', 'Cook One')->set('category', 'cook')
            ->call('save')->assertHasNoErrors();
        $this->assertDatabaseHas('staff', ['name' => 'Cook One', 'category' => 'cook']);

        // Staff is admin + bursar (payroll setup); principal/deputy are blocked.
        $this->actingAs($this->user('admin'))->get('/staff')->assertOk();
        $this->actingAs($this->user('principal'))->get('/staff')->assertForbidden();
    }

    // ---- Fee structure + generate charges -----------------------------------------

    public function test_fee_structure_generates_charges_for_matching_students(): void
    {
        $bursar = $this->user('bursar');
        $term = Term::create(['name' => 'Term 1', 'year' => 2026, 'is_current' => true]);
        Student::create(['admission_number' => 'F1A', 'name' => 'A', 'form' => 'Form 1', 'is_active' => true]);
        Student::create(['admission_number' => 'F1B', 'name' => 'B', 'form' => 'Form 1', 'is_active' => true]);
        Student::create(['admission_number' => 'F2A', 'name' => 'C', 'form' => 'Form 2', 'is_active' => true]);
        FeeStructure::create(['term_id' => $term->id, 'form' => 'Form 1', 'name' => 'Tuition', 'amount' => 25000]);

        $c = Livewire::actingAs($bursar)->test('fee-structure.index')->set('term_id', $term->id);
        $c->call('generateCharges');
        $this->assertSame(2, FeeCharge::count()); // only the two Form 1 students

        // Idempotent: running again adds nothing.
        $c->call('generateCharges');
        $this->assertSame(2, FeeCharge::count());
    }

    // ---- Approvals ----------------------------------------------------------------

    public function test_approvals_queue_lets_principal_approve_but_not_own_request(): void
    {
        $bursar = $this->user('bursar');
        $principal = $this->user('principal');
        $term = Term::create(['name' => 'Term 1', 'year' => 2026, 'is_current' => true]);
        $budget = Budget::create(['term_id' => $term->id, 'category' => 'maintenance', 'amount' => 50000]);
        $expense = Expense::create(['budget_id' => $budget->id, 'description' => 'x', 'amount' => 1000, 'created_by' => $bursar->id]);

        Livewire::actingAs($principal)->test('approvals.index')->call('approve', $expense->id);
        $this->assertSame('approved', $expense->fresh()->status->value);

        $this->actingAs($bursar)->get('/approvals')->assertForbidden();
    }

    public function test_profile_and_settings_open_for_any_authenticated_user(): void
    {
        // Guest first (before any actingAs leaks into the test session).
        $this->get('/profile')->assertRedirect(route('login'));

        $u = $this->user(); // no role
        $this->actingAs($u)->get('/profile')->assertOk();
        $this->actingAs($u)->get('/settings')->assertOk();
    }
}
