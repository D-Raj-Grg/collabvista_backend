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
        Schema::create('collaborations', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();

            // Campaign (optional - can create standalone collaboration)
            $table->foreignId('campaign_id')->nullable()->constrained('campaigns')->nullOnDelete();

            // Creator and Brand
            $table->foreignId('creator_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained('organizations')->cascadeOnDelete();

            // Service (optional - if based on a service listing)
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();

            // Collaboration details
            $table->text('brief')->nullable()->comment('Collaboration brief/requirements');
            $table->json('deliverables')->nullable()->comment('Expected deliverables');

            // Agreement terms
            $table->decimal('agreed_price', 10, 2);
            $table->date('deadline')->nullable();
            $table->unsignedInteger('allowed_revisions')->default(2);
            $table->unsignedInteger('revision_count')->default(0);

            // Status
            $table->enum('status', [
                'PENDING',
                'ACCEPTED',
                'IN_PROGRESS',
                'DELIVERED',
                'COMPLETED',
                'CANCELLED',
                'DISPUTED',
            ])->default('PENDING');

            // Payment status
            $table->enum('payment_status', ['PENDING', 'ESCROWED', 'RELEASED', 'REFUNDED'])->default('PENDING');

            // Payment reference
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();

            // Ratings and reviews (filled after completion)
            $table->unsignedTinyInteger('creator_rating')->nullable()->comment('Brand rates creator (1-5)');
            $table->text('creator_review')->nullable();
            $table->unsignedTinyInteger('brand_rating')->nullable()->comment('Creator rates brand (1-5)');
            $table->text('brand_review')->nullable();

            // Dispute information
            $table->timestamp('disputed_at')->nullable();
            $table->text('dispute_reason')->nullable();
            $table->text('admin_notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index('campaign_id');
            $table->index('creator_id');
            $table->index('brand_id');
            $table->index('service_id');
            $table->index('status');
            $table->index('payment_status');
            $table->index('deadline');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('collaborations');
    }
};
