<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('income', function (Blueprint $table) {
            $table->id();
            // Nullable for unmatched M-PESA payments and non-student income (grants, donations).
            $table->foreignId('student_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('term_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('source');                       // mpesa, bank, government, donation, cash
            $table->decimal('amount', 12, 2);                // credit
            $table->string('status')->default('matched');    // matched | unmatched
            $table->string('reference')->nullable();          // M-PESA receipt / bank ref
            $table->string('payer_name')->nullable();
            $table->string('typed_admission_number')->nullable(); // what the payer typed (for unmatched)
            $table->string('phone')->nullable();
            $table->timestamp('paid_at')->nullable();
            // Audit ref to the user who recorded a manual entry (null for raw M-PESA callbacks).
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Prevent recording the same M-PESA transaction twice.
            $table->unique(['source', 'reference']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('income');
    }
};
