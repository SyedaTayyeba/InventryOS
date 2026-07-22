<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Replaces Laravel's default password_reset_tokens table (keyed only by email)
 * with a tenant-scoped version. Because a user's email is unique per-company
 * rather than globally (see users migration), a reset token must be looked up
 * by (company_id, email) together — otherwise a token generated for
 * owner@example.com at Company A could be used to reset owner@example.com at
 * Company B if that email happened to also exist there.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('password_reset_tokens');

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('email');
            $table->string('token'); // hashed
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->index(['company_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_tokens');

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }
};
