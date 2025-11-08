<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // For PostgreSQL, we need to drop the constraint first
        DB::statement('ALTER TABLE campaigns DROP CONSTRAINT campaigns_status_check');

        // Update existing statuses BEFORE adding new constraint
        DB::table('campaigns')->where('status', 'OPEN')->update(['status' => 'RUNNING']);
        DB::table('campaigns')->where('status', 'IN_PROGRESS')->update(['status' => 'RUNNING']);

        // Now add the new constraint
        DB::statement("ALTER TABLE campaigns ADD CONSTRAINT campaigns_status_check CHECK (status IN ('DRAFT', 'RUNNING', 'PAUSED', 'COMPLETED', 'CANCELLED'))");

        // Set default
        DB::statement("ALTER TABLE campaigns ALTER COLUMN status SET DEFAULT 'RUNNING'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Reverse the changes
        DB::statement('ALTER TABLE campaigns DROP CONSTRAINT campaigns_status_check');
        DB::statement("ALTER TABLE campaigns ADD CONSTRAINT campaigns_status_check CHECK (status IN ('DRAFT', 'OPEN', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED'))");

        // Revert statuses
        DB::table('campaigns')->where('status', 'RUNNING')->update(['status' => 'OPEN']);
        DB::table('campaigns')->where('status', 'PAUSED')->update(['status' => 'DRAFT']);

        // Set default
        DB::statement("ALTER TABLE campaigns ALTER COLUMN status SET DEFAULT 'OPEN'");
    }
};
