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
        Schema::create('services', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();

            // Creator who owns this service
            $table->foreignId('creator_id')->constrained('users')->cascadeOnDelete();

            // Workspace for multi-tenancy
            $table->foreignId('workspace_id')->constrained('workspaces')->cascadeOnDelete();

            // Service details
            $table->string('title');
            $table->text('description');
            $table->string('category')->nullable();

            // Platform
            $table->enum('platform', ['TIKTOK', 'INSTAGRAM', 'YOUTUBE', 'FACEBOOK', 'TWITTER', 'OTHER'])->nullable();

            // Deliverables (JSON array describing what client gets)
            $table->json('deliverables')->nullable()->comment('Array of deliverable items');

            // Pricing and timing
            $table->decimal('price', 10, 2);
            $table->unsignedInteger('delivery_time')->comment('Delivery time in days');

            // Status
            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index('creator_id');
            $table->index('workspace_id');
            $table->index('category');
            $table->index('platform');
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
