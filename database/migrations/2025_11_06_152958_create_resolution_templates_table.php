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
        Schema::create('resolution_templates', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();

            $table->string('name'); // e.g., "Partial Delivery - 60/40 Split"
            $table->text('description')->nullable();

            // Pre-configured resolution
            $table->enum('resolution_type', ['CREATOR_WIN', 'BRAND_WIN', 'SPLIT']);
            $table->decimal('creator_percentage', 5, 2)->nullable();
            $table->decimal('brand_percentage', 5, 2)->nullable();

            // Template text for admin notes
            $table->text('notes_template');

            // When to suggest this template
            $table->enum('dispute_category', [
                'QUALITY_ISSUE',
                'MISSED_DEADLINE',
                'INCOMPLETE_DELIVERY',
                'SCOPE_CHANGE',
                'PAYMENT_ISSUE',
                'COMMUNICATION_BREAKDOWN',
                'OTHER',
            ])->nullable();

            // Usage stats
            $table->unsignedInteger('times_used')->default(0);
            $table->decimal('avg_satisfaction', 3, 2)->nullable(); // 1-5 stars

            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by');

            $table->timestamps();

            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
            $table->index(['is_active', 'dispute_category']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('resolution_templates');
    }
};
