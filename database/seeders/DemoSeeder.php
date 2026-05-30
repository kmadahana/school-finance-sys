<?php

namespace Database\Seeders;

use App\Models\Budget;
use App\Models\FeeCharge;
use App\Models\Staff;
use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Demo data so the income screens are usable straight away in local/dev.
 * Idempotent — safe to re-run. Not intended for production.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $term = Term::firstOrCreate(
            ['name' => 'Term 1', 'year' => 2026],
            ['is_current' => true, 'starts_on' => '2026-01-06', 'ends_on' => '2026-04-10'],
        );

        // Logins to exercise the workflow end to end (bursar requests, principal approves).
        foreach ([
            ['bursar@mwangaza.ac.ke', 'Penina Bursar', 'bursar'],
            ['principal@mwangaza.ac.ke', 'Peter Principal', 'principal'],
            ['deputy@mwangaza.ac.ke', 'Diana Deputy', 'deputy_principal'],
        ] as [$email, $name, $role]) {
            $user = User::firstOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => Hash::make('password'), 'email_verified_at' => now(), 'is_active' => true],
            );
            $user->syncRoles([$role]);
        }

        // A few payees (no logins) and a budget so the expense screen is usable.
        foreach ([
            ['John Mwalimu', 'bom_teacher'],
            ['Grace Cook', 'cook'],
            ['Sam Askari', 'security'],
        ] as [$name, $category]) {
            Staff::firstOrCreate(['name' => $name], ['category' => $category, 'is_active' => true]);
        }

        // Seeded budgets are pre-approved so the demo is immediately usable.
        $approved = ['status' => 'approved', 'approved_at' => now()];
        Budget::firstOrCreate(['term_id' => $term->id, 'category' => 'maintenance'], ['amount' => 200000] + $approved);
        Budget::firstOrCreate(['term_id' => $term->id, 'category' => 'utilities'], ['amount' => 80000] + $approved);
        Budget::firstOrCreate(['term_id' => $term->id, 'category' => 'salaries'], ['amount' => 3000000] + $approved);

        foreach ([
            ['ADM001', 'Asha Mwangi', 'Form 1'],
            ['ADM002', 'Brian Otieno', 'Form 2'],
            ['ADM003', 'Carol Njeri', 'Form 3'],
        ] as [$adm, $name, $form]) {
            $student = Student::firstOrCreate(
                ['admission_number' => $adm],
                ['name' => $name, 'form' => $form, 'is_active' => true],
            );

            // Give each a tuition charge for the term (only once).
            if (! $student->feeCharges()->where('term_id', $term->id)->exists()) {
                FeeCharge::create([
                    'student_id' => $student->id,
                    'term_id' => $term->id,
                    'description' => 'Term 1 tuition',
                    'amount' => 30000,
                ]);
            }
        }
    }
}
