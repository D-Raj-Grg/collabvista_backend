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
        Schema::table('collaborations', function (Blueprint $table): void {
            $table->foreignId('creator_organization_id')
                ->nullable()
                ->after('creator_id')
                ->constrained('organizations')
                ->onDelete('cascade');

            $table->index('creator_organization_id');
        });

        // Backfill existing collaborations with creator organization IDs (PostgreSQL syntax)
        \Illuminate\Support\Facades\DB::statement('
            UPDATE collaborations
            SET creator_organization_id = creator_profiles.organization_id
            FROM creator_profiles
            WHERE collaborations.creator_id = creator_profiles.user_id
            AND collaborations.creator_organization_id IS NULL
        ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('collaborations', function (Blueprint $table): void {
            $table->dropForeign(['creator_organization_id']);
            $table->dropIndex(['creator_organization_id']);
            $table->dropColumn('creator_organization_id');
        });
    }
};
