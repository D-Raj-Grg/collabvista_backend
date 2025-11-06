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
            // Add user_type enum (CREATOR, BRAND, ADMIN)
            $table->enum('user_type', ['CREATOR', 'BRAND', 'ADMIN'])->default('CREATOR')->after('email');

            // Add phone for contact
            $table->string('phone')->nullable()->after('user_type');

            // Add profile_image (overrides avatar field for custom profiles)
            $table->string('profile_image')->nullable()->after('phone');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['user_type', 'phone', 'profile_image']);
        });
    }
};
