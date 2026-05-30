<?php

namespace Tests\Feature;

use App\Enums\IncomeSource;
use App\Enums\IncomeStatus;
use App\Models\Income;
use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use App\Services\MpesaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class IncomeSideTest extends TestCase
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

    private function confirmationPayload(array $overrides = []): array
    {
        return array_merge([
            'TransactionType' => 'Pay Bill',
            'TransID' => 'RKT1A2B3C4',
            'TransTime' => '20260301120000',
            'TransAmount' => '5000.00',
            'BusinessShortCode' => '600000',
            'BillRefNumber' => 'ADM001',
            'MSISDN' => '254708000000',
            'FirstName' => 'JANE',
            'LastName' => 'WANJIRU',
        ], $overrides);
    }

    // ---- (a) manual income screen -------------------------------------------------

    public function test_bursar_records_manual_income_into_the_ledger(): void
    {
        $bursar = $this->bursar();
        $term = Term::create(['name' => 'Term 1', 'year' => 2026, 'is_current' => true]);

        Livewire::actingAs($bursar)
            ->test('income.record-income')
            ->set('source', 'government')
            ->set('amount', '120000')
            ->set('term_id', $term->id)
            ->set('payer_name', 'Ministry of Education')
            ->call('record')
            ->assertHasNoErrors();

        $income = Income::first();
        $this->assertSame(IncomeSource::Government, $income->source);
        $this->assertSame(IncomeStatus::Matched, $income->status);
        $this->assertSame($bursar->id, $income->recorded_by);
        $this->assertNull($income->student_id);
    }

    public function test_manual_income_with_admission_number_links_the_student(): void
    {
        $bursar = $this->bursar();
        $term = Term::create(['name' => 'Term 1', 'year' => 2026, 'is_current' => true]);
        $student = Student::create(['admission_number' => 'ADM001', 'name' => 'Asha']);

        Livewire::actingAs($bursar)
            ->test('income.record-income')
            ->set('source', 'bank')->set('amount', '5000')->set('term_id', $term->id)
            ->set('admission_number', 'ADM001')
            ->call('record')->assertHasNoErrors();

        $this->assertSame($student->id, Income::first()->student_id);
    }

    public function test_manual_income_rejects_unknown_admission_number(): void
    {
        $bursar = $this->bursar();

        Livewire::actingAs($bursar)
            ->test('income.record-income')
            ->set('source', 'bank')->set('amount', '5000')->set('admission_number', 'NOPE')
            ->call('record')
            ->assertHasErrors('admission_number');

        $this->assertSame(0, Income::count());
    }

    public function test_non_bursar_cannot_open_income_screen(): void
    {
        $principal = User::factory()->create();
        $principal->assignRole('principal');

        Livewire::actingAs($principal)->test('income.record-income')->assertForbidden();
    }

    // ---- (b) M-PESA C2B confirmation ----------------------------------------------

    public function test_c2b_confirmation_matches_payment_to_student(): void
    {
        Term::create(['name' => 'Term 1', 'year' => 2026, 'is_current' => true]);
        $student = Student::create(['admission_number' => 'ADM001', 'name' => 'Asha']);

        $this->postJson('/api/payments/confirmation', $this->confirmationPayload())
            ->assertOk()
            ->assertJson(['ResultCode' => 0]);

        $income = Income::first();
        $this->assertSame(IncomeStatus::Matched, $income->status);
        $this->assertSame($student->id, $income->student_id);
        $this->assertSame('RKT1A2B3C4', $income->reference);
        $this->assertSame('JANE WANJIRU', $income->payer_name);
    }

    public function test_c2b_confirmation_records_unmatched_when_no_student(): void
    {
        $this->postJson('/api/payments/confirmation', $this->confirmationPayload(['BillRefNumber' => 'GHOST99']))
            ->assertOk();

        $income = Income::first();
        $this->assertSame(IncomeStatus::Unmatched, $income->status);
        $this->assertNull($income->student_id);
        $this->assertSame('GHOST99', $income->typed_admission_number);
    }

    public function test_c2b_confirmation_is_idempotent_on_trans_id(): void
    {
        Student::create(['admission_number' => 'ADM001', 'name' => 'Asha']);

        $this->postJson('/api/payments/confirmation', $this->confirmationPayload())->assertOk();
        $this->postJson('/api/payments/confirmation', $this->confirmationPayload())->assertOk();

        $this->assertSame(1, Income::count()); // not double-recorded
    }

    public function test_validation_endpoint_accepts(): void
    {
        $this->postJson('/api/payments/validation', [])->assertOk()->assertJson(['ResultCode' => 0]);
    }

    // ---- (c) unmatched-payment resolution -----------------------------------------

    public function test_bursar_assigns_unmatched_payment_to_student(): void
    {
        $bursar = $this->bursar();
        $term = Term::create(['name' => 'Term 1', 'year' => 2026, 'is_current' => true]);
        $student = Student::create(['admission_number' => 'ADM001', 'name' => 'Asha']);
        $income = Income::create([
            'source' => IncomeSource::Mpesa, 'amount' => 5000, 'status' => IncomeStatus::Unmatched,
            'reference' => 'RKT1A2B3C4', 'typed_admission_number' => 'ADMOO1',
        ]);

        Livewire::actingAs($bursar)
            ->test('income.unmatched-payments')
            ->call('openAssign', $income->id)
            ->set('assignAdmission', 'ADM001')
            ->set('assignTermId', $term->id)
            ->call('assign')
            ->assertHasNoErrors();

        $income->refresh();
        $this->assertSame(IncomeStatus::Matched, $income->status);
        $this->assertSame($student->id, $income->student_id);
        $this->assertSame($term->id, $income->term_id);
    }

    // ---- MpesaService -------------------------------------------------------------

    public function test_mpesa_service_fetches_token_and_registers_urls(): void
    {
        Http::fake([
            '*/oauth/v1/generate*' => Http::response(['access_token' => 'TOKEN123', 'expires_in' => '3599']),
            '*/mpesa/c2b/v1/registerurl' => Http::response(['ResponseDescription' => 'Success']),
        ]);

        $service = new MpesaService([
            'base_url' => 'https://sandbox.safaricom.co.ke',
            'consumer_key' => 'key', 'consumer_secret' => 'secret', 'shortcode' => '600000',
            'confirmation_url' => 'https://x.test/api/payments/confirmation',
            'validation_url' => 'https://x.test/api/payments/validation',
        ]);

        $this->assertSame('TOKEN123', $service->accessToken());

        $result = $service->registerC2bUrls();
        $this->assertTrue($result['ok']);
        $this->assertSame(200, $result['status']);
        $this->assertSame('Success', $result['body']['ResponseDescription']);
        // The sent payload echoes exactly what we posted (useful for debugging).
        $this->assertSame('600000', $result['sent']['ShortCode']);
        $this->assertSame('https://x.test/api/payments/confirmation', $result['sent']['ConfirmationURL']);

        Http::assertSent(fn ($request) => str_contains($request->url(), 'registerurl')
            && $request['ShortCode'] === '600000'
            && $request['ConfirmationURL'] === 'https://x.test/api/payments/confirmation');
    }
}
