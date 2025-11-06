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
        Schema::table('payments', function (Blueprint $table): void {
            // Add collaboration_id for collaboration payments (nullable for subscription payments)
            $table->foreignId('collaboration_id')->nullable()->after('organization_id')->constrained('collaborations')->nullOnDelete();

            // Add payment_type enum (SUBSCRIPTION, ESCROW, PAYOUT)
            $table->enum('payment_type', ['SUBSCRIPTION', 'ESCROW', 'PAYOUT'])->default('SUBSCRIPTION')->after('status');

            // Add commission fields for collaboration payments
            $table->decimal('commission_rate', 5, 2)->nullable()->after('amount')->comment('Commission percentage (e.g., 15.00)');
            $table->decimal('commission_amount', 10, 2)->nullable()->after('commission_rate')->comment('Calculated commission amount');
            $table->decimal('net_amount', 10, 2)->nullable()->after('commission_amount')->comment('Amount after commission (for payouts to creators)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropForeign(['collaboration_id']);
            $table->dropColumn([
                'collaboration_id',
                'payment_type',
                'commission_rate',
                'commission_amount',
                'net_amount',
            ]);
        });
    }
};
