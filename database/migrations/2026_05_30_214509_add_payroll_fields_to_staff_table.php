<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 'type' becomes 'category' (clearer for payroll).
        Schema::table('staff', function (Blueprint $table) {
            $table->renameColumn('type', 'category');
        });

        Schema::table('staff', function (Blueprint $table) {
            // What the SCHOOL pays monthly. 0 for TSC teachers (paid by government).
            $table->decimal('base_salary', 12, 2)->default(0)->after('category');
            // Optional extra school duty (e.g. "Boarding Master") and its school-paid allowance.
            $table->string('extra_duty')->nullable()->after('base_salary');
            $table->decimal('allowance', 12, 2)->default(0)->after('extra_duty');
        });
    }

    public function down(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            $table->dropColumn(['base_salary', 'extra_duty', 'allowance']);
        });
        Schema::table('staff', function (Blueprint $table) {
            $table->renameColumn('category', 'type');
        });
    }
};
