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
        Schema::create('campaigns', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();

            // Brand organization that owns this campaign
            $table->foreignId('brand_id')->constrained('organizations')->cascadeOnDelete();

            // Workspace for multi-tenancy
            $table->foreignId('workspace_id')->constrained('workspaces')->cascadeOnDelete();

            // Campaign details
            $table->string('title');
            $table->text('description');
            $table->string('category')->nullable();

            // Brief document (URL to uploaded file)
            $table->string('brief_document')->nullable();

            // Budget
            $table->decimal('budget_min', 10, 2)->nullable();
            $table->decimal('budget_max', 10, 2)->nullable();

            // Timeline
            $table->date('deadline')->nullable();

            // Target creators criteria (JSON)
            $table->json('target_creators')->nullable()->comment('Search criteria for matching creators');

            // Status
            $table->enum('status', ['DRAFT', 'OPEN', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED'])->default('DRAFT');

            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index('brand_id');
            $table->index('workspace_id');
            $table->index('category');
            $table->index('status');
            $table->index('deadline');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('campaigns');
    }
};
