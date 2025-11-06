<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            // Username - stored in lowercase without @ symbol
            $table->string('username', 30)->nullable()->after('email');
            $table->unique('username');
            $table->index('username'); // Add index for quick lookups

            // Timestamp for last username change (for 14-day cooldown enforcement)
            $table->timestamp('username_last_changed_at')->nullable()->after('username');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['username']);
            $table->dropIndex(['username']);
            $table->dropColumn(['username', 'username_last_changed_at']);
        });
    }
};
