<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_charges', function (Blueprint $table) {
            $table->id();
            // restrictOnDelete: you can't delete a student/term that has ledger history.
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('term_id')->constrained()->restrictOnDelete();
            $table->foreignId('fee_structure_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('description');
            $table->decimal('amount', 12, 2);        // debit — what the student owes
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_charges');
    }
};
