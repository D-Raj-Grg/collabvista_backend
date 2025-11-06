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
            // Who raised the dispute
            $table->unsignedBigInteger('disputed_by')->nullable()->after('disputed_at');
            $table->enum('disputed_by_party', ['CREATOR', 'BRAND', 'ADMIN'])->nullable()->after('disputed_by');

            // Dispute category/type
            $table->enum('dispute_category', [
                'QUALITY_ISSUE',
                'MISSED_DEADLINE',
                'INCOMPLETE_DELIVERY',
                'SCOPE_CHANGE',
                'PAYMENT_ISSUE',
                'COMMUNICATION_BREAKDOWN',
                'OTHER',
            ])->nullable()->after('dispute_reason');

            // Dispute severity
            $table->enum('dispute_severity', ['LOW', 'MEDIUM', 'HIGH', 'CRITICAL'])->default('MEDIUM')->after('dispute_category');

            // First response tracking
            $table->timestamp('admin_first_viewed_at')->nullable()->after('disputed_at');
            $table->unsignedBigInteger('admin_assigned_to')->nullable()->after('resolved_by');

            // Resolution satisfaction (post-resolution)
            $table->integer('creator_resolution_rating')->nullable()->after('resolution_notes'); // 1-5 stars
            $table->integer('brand_resolution_rating')->nullable()->after('creator_resolution_rating');   // 1-5 stars
            $table->text('creator_resolution_feedback')->nullable()->after('brand_resolution_rating');
            $table->text('brand_resolution_feedback')->nullable()->after('creator_resolution_feedback');

            // Foreign keys
            $table->foreign('disputed_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('admin_assigned_to')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('collaborations', function (Blueprint $table): void {
            // Drop foreign keys first
            $table->dropForeign(['disputed_by']);
            $table->dropForeign(['admin_assigned_to']);

            // Drop columns
            $table->dropColumn([
                'disputed_by',
                'disputed_by_party',
                'dispute_category',
                'dispute_severity',
                'admin_first_viewed_at',
                'admin_assigned_to',
                'creator_resolution_rating',
                'brand_resolution_rating',
                'creator_resolution_feedback',
                'brand_resolution_feedback',
            ]);
        });
    }
};
