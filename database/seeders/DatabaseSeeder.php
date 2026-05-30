<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Roles + the starter admin.
        $this->call(RoleSeeder::class);

        // Demo term/students/bursar for local development.
        $this->call(DemoSeeder::class);
    }
}
