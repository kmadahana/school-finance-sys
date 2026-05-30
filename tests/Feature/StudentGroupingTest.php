<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class StudentGroupingTest extends TestCase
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

    private function bursar(): User
    {
        $u = User::factory()->create();
        $u->assignRole('bursar');

        return $u;
    }

    private function seedStudents(): void
    {
        Student::create(['admission_number' => 'B100', 'name' => 'Alpha One', 'form' => 'Form 1', 'is_active' => true]);
        Student::create(['admission_number' => 'A050', 'name' => 'Beta Two', 'form' => 'Form 2', 'is_active' => true]);
        Student::create(['admission_number' => 'C010', 'name' => 'Gamma Three', 'form' => 'Form 1', 'is_active' => true]);
    }

    public function test_filter_by_class_limits_the_list(): void
    {
        $this->seedStudents();

        Livewire::actingAs($this->bursar())->test('students.index')
            ->set('formFilter', 'Form 1')
            ->assertSee('Alpha One')
            ->assertSee('Gamma Three')
            ->assertDontSee('Beta Two');
    }

    public function test_group_by_class_shows_class_headers(): void
    {
        $this->seedStudents();

        Livewire::actingAs($this->bursar())->test('students.index')
            ->set('grouping', 'class')
            ->assertSee('Form 1')
            ->assertSee('Form 2');
    }

    public function test_admission_ordering_lists_ascending(): void
    {
        $this->seedStudents();

        $html = Livewire::actingAs($this->bursar())->test('students.index')
            ->set('grouping', 'admission')
            ->html();

        // A050 should appear before B100 which appears before C010.
        $this->assertLessThan(strpos($html, 'B100'), strpos($html, 'A050'));
        $this->assertLessThan(strpos($html, 'C010'), strpos($html, 'B100'));
    }
}
