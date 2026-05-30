<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_id')->constrained()->restrictOnDelete();
            // Payee: a staff member, or a free-text vendor name.
            $table->foreignId('staff_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('payee_name')->nullable();
            $table->string('description');
            $table->decimal('amount', 12, 2);
            $table->string('status')->default('pending');     // pending | approved | paid | rejected
            // Separation of duties lives in these two columns: creator must differ from approver.
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('paid_reference')->nullable();      // simulated M-PESA B2C disbursement id
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
