<?php

namespace Database\Seeders;

use App\Models\FeeStructure;
use App\Models\Student;
use App\Models\Term;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds 500 students (admission numbers 15000–15499) with a Tuition charge each,
 * so every student has a non-zero balance to pay against. Idempotent — re-running
 * skips admission numbers that already exist.
 */
class StudentTestSeeder extends Seeder
{
    private const ADM_START = 15000;

    private const ADM_END = 15499; // inclusive → exactly 500

    private const TUITION = 25000;

    private array $firstNames = [
        'Brian', 'Kevin', 'Mercy', 'Faith', 'Ann', 'John', 'Peter', 'Mary', 'Grace', 'James',
        'Daniel', 'Esther', 'Joseph', 'Naomi', 'Samuel', 'Ruth', 'David', 'Caroline', 'Dennis', 'Lucy',
        'Felix', 'Wanjiku', 'Brian', 'Achieng', 'Kamau', 'Njeri', 'Cheptoo', 'Kiprono', 'Aisha', 'Omar',
    ];

    private array $surnames = [
        'Mwangi', 'Otieno', 'Wanjiru', 'Kamau', 'Njoroge', 'Achieng', 'Kiprotich', 'Wafula', 'Mutua', 'Owino',
        'Cheruiyot', 'Maina', 'Onyango', 'Kibet', 'Njuguna', 'Wambui', 'Omondi', 'Korir', 'Hassan', 'Abdi',
    ];

    public function run(): void
    {
        $forms = ['Form 1', 'Form 2', 'Form 3', 'Form 4'];
        $streams = ['North', 'South', 'East', 'West'];

        DB::transaction(function () use ($forms, $streams) {
            // 1) Current term (create if none).
            $term = Term::current()->first() ?? Term::firstOrCreate(
                ['name' => 'Term 1', 'year' => 2026],
                ['is_current' => true, 'starts_on' => '2026-01-06', 'ends_on' => '2026-04-10'],
            );

            // 2) One Tuition fee structure per form for the term.
            $structures = [];
            foreach ($forms as $form) {
                $structures[$form] = FeeStructure::firstOrCreate(
                    ['term_id' => $term->id, 'form' => $form, 'name' => 'Tuition'],
                    ['amount' => self::TUITION],
                );
            }

            // 3) Which admission numbers still need creating (idempotent skip).
            $all = array_map('strval', range(self::ADM_START, self::ADM_END));
            $existing = Student::whereIn('admission_number', $all)->pluck('admission_number')->all();
            $todo = array_values(array_diff($all, $existing));

            $now = now();

            // 4) Chunked inserts: students, then their matching fee charges.
            foreach (array_chunk($todo, 100) as $chunk) {
                $students = [];
                foreach ($chunk as $adm) {
                    $students[] = [
                        'admission_number' => $adm,
                        'name' => $this->firstNames[array_rand($this->firstNames)].' '.$this->surnames[array_rand($this->surnames)],
                        'form' => $forms[array_rand($forms)],
                        'stream' => $streams[array_rand($streams)],
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                Student::insert($students);

                // Re-read this chunk to get ids + the form we just assigned.
                $created = Student::whereIn('admission_number', $chunk)->get(['id', 'form']);
                $charges = $created->map(fn ($s) => [
                    'student_id' => $s->id,
                    'term_id' => $term->id,
                    'fee_structure_id' => $structures[$s->form]->id,
                    'description' => "Tuition - {$term->name} {$term->year}",
                    'amount' => $structures[$s->form]->amount,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all();

                DB::table('fee_charges')->insert($charges);
            }

            $this->command?->info('Seeded '.count($todo).' new students ('.count($existing).' already existed).');
        });
    }
}
