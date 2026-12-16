<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Existing users become editors. Promote the first admin with:
     * php artisan user:role you@example.org admin
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('editor')->after('email')->index();
            // Set when an admin sends an invite; cleared when the user accepts it.
            $table->timestamp('invited_at')->nullable()->after('role');
        });

        // Separate from password_reset_tokens so a 30-minute reset token can't be
        // used as a 7-day invite token (or the other way round).
        Schema::create('user_invitation_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_invitation_tokens');

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn(['role', 'invited_at']);
        });
    }
};
