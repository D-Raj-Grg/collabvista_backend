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
        Schema::table('payout_requests', function (Blueprint $table): void {
            // Organization ID for brand payouts (nullable for backward compatibility with creator payouts)
            $table->foreignId('organization_id')
                ->nullable()
                ->after('user_id')
                ->constrained('organizations')
                ->cascadeOnDelete();

            // User type to distinguish between creator and brand payouts
            $table->enum('user_type', ['CREATOR', 'BRAND'])
                ->default('CREATOR')
                ->after('organization_id')
                ->comment('Type of user requesting payout');

            // Verification documents for brands (business registration, etc.)
            $table->json('verification_documents')
                ->nullable()
                ->after('account_details')
                ->comment('Business registration and verification documents for brand payouts');

            // Last payout date for frequency tracking
            $table->timestamp('last_payout_date')
                ->nullable()
                ->after('processed_at')
                ->comment('Date of last completed payout (for frequency limits)');

            // Indexes
            $table->index('organization_id');
            $table->index('user_type');
            $table->index('last_payout_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payout_requests', function (Blueprint $table): void {
            $table->dropForeign(['organization_id']);
            $table->dropIndex(['organization_id']);
            $table->dropIndex(['user_type']);
            $table->dropIndex(['last_payout_date']);
            $table->dropColumn([
                'organization_id',
                'user_type',
                'verification_documents',
                'last_payout_date',
            ]);
        });
    }
};
