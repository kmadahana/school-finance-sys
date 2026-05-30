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
        Schema::table('expenses', function (Blueprint $table) {
            // Set for payroll expenses (e.g. "May 2026"); null for normal expenses.
            // Lets us de-duplicate a payroll run per staff member per period.
            $table->string('payroll_period')->nullable()->after('paid_reference');
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropColumn('payroll_period');
        });
    }
};
