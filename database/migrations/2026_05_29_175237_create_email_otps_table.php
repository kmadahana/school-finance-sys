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
        Schema::create('email_otps', function (Blueprint $table) {
            $table->id();
            $table->string('email')->index();
            // 'registration' | 'password_reset' — one active code per (email, purpose).
            $table->string('purpose');
            // We store ONLY a bcrypt hash of the code, never the plaintext.
            $table->string('otp_hash');
            $table->timestamp('expires_at');
            // Wrong-guess counter; the code is invalidated once it hits the configured max.
            $table->unsignedTinyInteger('attempts')->default(0);
            // Set when the correct code is entered; gates the final password step
            // server-side so a client can't skip ahead by faking the Livewire state.
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->unique(['email', 'purpose']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_otps');
    }
};
