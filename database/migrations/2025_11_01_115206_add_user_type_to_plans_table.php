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
        Schema::table('plans', function (Blueprint $table): void {
            $table->enum('user_type', ['CREATOR', 'BRAND', 'GLOBAL'])
                ->default('GLOBAL')
                ->after('slug')
                ->comment('Plan target user type: CREATOR, BRAND, or GLOBAL (all users)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->dropColumn('user_type');
        });
    }
};
