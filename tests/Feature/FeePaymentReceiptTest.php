<?php

namespace Tests\Feature;

use App\Enums\IncomeSource;
use App\Enums\IncomeStatus;
use App\Models\FeeCharge;
use App\Models\Income;
use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class FeePaymentReceiptTest extends TestCase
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

    private function user(string $role): User
    {
        $u = User::factory()->create();
        $u->assignRole($role);

        return $u;
    }

    private function seedScenario(): array
    {
        $term = Term::create(['name' => 'Term 1', 'year' => 2026, 'is_current' => true]);
        $student = Student::create(['admission_number' => 'ADM900', 'name' => 'Receipt Pupil', 'form' => 'Form 3', 'is_active' => true]);
        FeeCharge::create(['student_id' => $student->id, 'term_id' => $term->id, 'description' => 'Tuition', 'amount' => 30000]);

        $p1 = Income::create(['student_id' => $student->id, 'term_id' => $term->id, 'source' => IncomeSource::Mpesa, 'amount' => 10000, 'status' => IncomeStatus::Matched, 'reference' => 'RCT001', 'payer_name' => 'Parent A']);
        $p2 = Income::create(['student_id' => $student->id, 'term_id' => $term->id, 'source' => IncomeSource::Bank, 'amount' => 5000, 'status' => IncomeStatus::Matched, 'reference' => 'RCT002']);

        return [$student, $p1, $p2];
    }

    public function test_receipt_renders_with_details_and_running_balance(): void
    {
        [$student, $p1, $p2] = $this->seedScenario();

        $this->actingAs($this->user('bursar'))->get(route('income.receipt', $p1))
            ->assertOk()
            ->assertSee('Receipt Pupil')
            ->assertSee('ADM900')
            ->assertSee('RCT001')
            ->assertSee('10,000.00')           // amount
            ->assertSee('20,000.00');           // balance after: 30,000 − 10,000

        // Second payment's receipt shows the lower running balance.
        $this->actingAs($this->user('bursar'))->get(route('income.receipt', $p2))
            ->assertOk()
            ->assertSee('15,000.00');           // 30,000 − (10,000 + 5,000)
    }

    public function test_non_fee_income_has_no_receipt(): void
    {
        $govt = Income::create(['source' => IncomeSource::Government, 'amount' => 50000, 'status' => IncomeStatus::Matched]);

        $this->actingAs($this->user('bursar'))->get(route('income.receipt', $govt))->assertNotFound();
    }

    public function test_receipt_is_restricted_to_finance_roles(): void
    {
        [, $p1] = $this->seedScenario();

        // Guest first (actingAs persists across calls within a test).
        $this->get(route('income.receipt', $p1))->assertRedirect(route('login'));
        $this->actingAs($this->user('principal'))->get(route('income.receipt', $p1))->assertOk();
        $this->actingAs($this->user('admin'))->get(route('income.receipt', $p1))->assertForbidden();
    }
}
