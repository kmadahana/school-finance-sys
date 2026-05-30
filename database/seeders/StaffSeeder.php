<?php

namespace Database\Seeders;

use App\Models\Staff;
use Illuminate\Database\Seeder;

/**
 * Seeds 40 staff PAYEES (no logins) across the school's categories.
 * Idempotent: deterministic names (seeded RNG) + firstOrCreate by name, so re-running
 * adds nothing. TSC teachers get base_salary 0 (paid by government) + an extra-duty allowance.
 */
class StaffSeeder extends Seeder
{
    private array $firstNames = [
        'Brian', 'Kevin', 'Mercy', 'Faith', 'John', 'Peter', 'Mary', 'Grace', 'James', 'Daniel',
        'Esther', 'Joseph', 'Naomi', 'Samuel', 'Ruth', 'David', 'Caroline', 'Dennis', 'Lucy', 'Felix',
        'Wanjiku', 'Otieno', 'Kamau', 'Njeri', 'Cheptoo', 'Kiprono', 'Aisha', 'Omar', 'Beatrice', 'Geoffrey',
        'Pauline', 'Stephen', 'Janet', 'Moses', 'Agnes', 'Vincent', 'Rose', 'Patrick', 'Hellen', 'Charles',
    ];

    private array $surnames = [
        'Mwangi', 'Otieno', 'Wanjiru', 'Kamau', 'Njoroge', 'Achieng', 'Kiprotich', 'Wafula', 'Mutua', 'Owino',
        'Cheruiyot', 'Maina', 'Onyango', 'Kibet', 'Njuguna', 'Wambui', 'Omondi', 'Korir', 'Hassan', 'Abdi',
        'Barasa', 'Chebet', 'Gitonga', 'Kemboi', 'Makau', 'Nyaga', 'Ouma', 'Rotich', 'Wekesa', 'Mbugua',
    ];

    private array $extraDuties = ['Boarding Master', 'Games Master', 'Deputy Boarding Master', 'Club Patron', 'Director of Studies'];

    public function run(): void
    {
        // Fixed seed → identical names/figures every run → firstOrCreate stays idempotent.
        mt_srand(20260531);

        $used = [];
        $nextName = function () use (&$used): string {
            do {
                $name = $this->firstNames[mt_rand(0, count($this->firstNames) - 1)]
                    .' '.$this->surnames[mt_rand(0, count($this->surnames) - 1)];
            } while (in_array($name, $used, true));
            $used[] = $name;

            return $name;
        };

        // [category, count, salaryMin, salaryMax]
        $plan = [
            ['bom_teacher', 8, 30000, 45000],
            ['cook', 5, 15000, 25000],
            ['cleaner', 6, 15000, 25000],
            ['security', 5, 15000, 25000],
            ['driver', 3, 25000, 35000],
            ['matron', 3, 25000, 35000],
            ['farm_worker', 5, 12000, 18000],
            ['tsc_teacher', 5, 0, 0], // base paid by govt; allowance only
        ];

        foreach ($plan as [$category, $count, $min, $max]) {
            for ($i = 0; $i < $count; $i++) {
                $isTsc = $category === 'tsc_teacher';

                Staff::firstOrCreate(
                    ['name' => $nextName()],
                    [
                        'category' => $category,
                        'phone' => '2547'.str_pad((string) mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT),
                        'base_salary' => $isTsc ? 0 : $this->salary($min, $max),
                        'extra_duty' => $isTsc ? $this->extraDuties[$i % count($this->extraDuties)] : null,
                        'allowance' => $isTsc ? $this->salary(5000, 15000) : 0,
                        'is_active' => true,
                    ],
                );
            }
        }

        $this->command?->info('StaffSeeder: '.Staff::count().' staff total in the table.');
    }

    /** A realistic figure within range, rounded to the nearest 500. */
    private function salary(int $min, int $max): int
    {
        return (int) (round(mt_rand($min, $max) / 500) * 500);
    }
}
