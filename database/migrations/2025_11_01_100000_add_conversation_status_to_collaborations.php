<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('collaborations', function (Blueprint $table): void {
            // Add conversation status column
            $table->enum('conversation_status', ['ACTIVE', 'COMPLETED', 'ARCHIVED'])
                ->default('ACTIVE')
                ->after('payment_status')
                ->comment('Conversation/messaging status independent of collaboration workflow');

            // Add metadata for tracking status changes
            $table->timestamp('conversation_status_changed_at')->nullable()->after('conversation_status');
            $table->foreignId('conversation_status_changed_by')->nullable()
                ->after('conversation_status_changed_at')
                ->constrained('users')
                ->nullOnDelete()
                ->comment('User who last changed conversation status');

            // Add index for filtering
            $table->index('conversation_status');
            $table->index(['conversation_status', 'updated_at']); // For sorted queries
        });

        // Update existing collaborations to ACTIVE
        DB::table('collaborations')->update(['conversation_status' => 'ACTIVE']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('collaborations', function (Blueprint $table): void {
            $table->dropIndex(['conversation_status']);
            $table->dropIndex(['conversation_status', 'updated_at']);
            $table->dropForeign(['conversation_status_changed_by']);
            $table->dropColumn([
                'conversation_status',
                'conversation_status_changed_at',
                'conversation_status_changed_by',
            ]);
        });
    }
};
