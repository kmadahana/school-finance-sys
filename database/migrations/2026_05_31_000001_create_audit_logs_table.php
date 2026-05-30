<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            // The actor. Null for system/M-PESA callbacks (no logged-in user).
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action')->index();                 // e.g. expense.approved
            $table->nullableMorphs('auditable');                 // the income/expense/budget row
            $table->string('description')->nullable();
            $table->json('properties')->nullable();              // amount, reference, before/after…
            $table->string('ip_address')->nullable();
            // Append-only: an audit row is written once and never updated.
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
