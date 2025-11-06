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
            // Dispute resolution fields
            $table->string('resolution_type')->nullable()->after('admin_notes'); // CREATOR_WIN, BRAND_WIN, SPLIT
            $table->decimal('creator_percentage', 5, 2)->nullable()->after('resolution_type'); // For SPLIT: 0-100
            $table->decimal('brand_percentage', 5, 2)->nullable()->after('creator_percentage'); // For SPLIT: 0-100
            $table->decimal('creator_payout', 10, 2)->nullable()->after('brand_percentage'); // Actual amount paid to creator
            $table->decimal('brand_refund', 10, 2)->nullable()->after('creator_payout'); // Actual amount refunded to brand
            $table->timestamp('resolved_at')->nullable()->after('brand_refund');
            $table->unsignedBigInteger('resolved_by')->nullable()->after('resolved_at'); // Admin user ID who resolved
            $table->text('resolution_notes')->nullable()->after('resolved_by'); // Admin's explanation
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('collaborations', function (Blueprint $table): void {
            $table->dropColumn([
                'resolution_type',
                'creator_percentage',
                'brand_percentage',
                'creator_payout',
                'brand_refund',
                'resolved_at',
                'resolved_by',
                'resolution_notes',
            ]);
        });
    }
};
