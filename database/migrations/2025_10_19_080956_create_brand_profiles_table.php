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
        Schema::create('brand_profiles', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();

            // One-to-one relationship with organizations
            $table->foreignId('organization_id')->unique()->constrained('organizations')->cascadeOnDelete();

            // Company information
            $table->string('industry')->nullable();
            $table->enum('company_size', ['1-10', '11-50', '51-200', '201-500', '500+'])->nullable();
            $table->text('description')->nullable();

            // Target audience and goals
            $table->string('target_audience')->nullable();
            $table->json('goals')->nullable()->comment('Array of marketing goals (awareness, sales, etc.)');

            // Budget and preferences
            $table->string('typical_budget_range')->nullable()->comment('E.g., "5000-15000 NPR per campaign"');
            $table->json('preferred_creator_categories')->nullable()->comment('Array of preferred creator categories');

            // Verification
            $table->boolean('verified')->default(false)->comment('Admin-verified badge');

            // Statistics
            $table->decimal('rating_avg', 3, 2)->default(0)->comment('Average rating from 0-5');
            $table->unsignedInteger('total_collaborations')->default(0);
            $table->unsignedInteger('total_reviews')->default(0);

            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index('industry');
            $table->index('verified');
            $table->index('rating_avg');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('brand_profiles');
    }
};
