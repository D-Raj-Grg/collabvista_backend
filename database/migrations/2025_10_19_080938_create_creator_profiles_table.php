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
        Schema::create('creator_profiles', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();

            // One-to-one relationship with users
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();

            // One-to-one relationship with organizations
            $table->foreignId('organization_id')->unique()->constrained('organizations')->cascadeOnDelete();

            // Profile information
            $table->text('bio')->nullable();
            $table->string('tagline')->nullable();
            $table->string('location')->nullable();
            $table->json('languages')->nullable()->comment('Array of languages spoken');

            // Categories and platforms (JSON arrays)
            $table->json('categories')->nullable()->comment('Array of creator categories (fashion, tech, food, etc.)');
            $table->json('platforms')->nullable()->comment('Array of platform objects with handle and followers');

            // Portfolio
            $table->json('content_samples')->nullable()->comment('Array of URLs to portfolio content');

            // Rates
            $table->decimal('hourly_rate', 10, 2)->nullable();
            $table->decimal('project_rate', 10, 2)->nullable();

            // Availability
            $table->enum('availability_status', ['AVAILABLE', 'BUSY', 'NOT_AVAILABLE'])->default('AVAILABLE');

            // Statistics
            $table->decimal('rating_avg', 3, 2)->default(0)->comment('Average rating from 0-5');
            $table->unsignedInteger('total_collaborations')->default(0);
            $table->unsignedInteger('total_reviews')->default(0);

            $table->timestamps();
            $table->softDeletes();

            // Indexes for search/filtering
            $table->index('location');
            $table->index('availability_status');
            $table->index('rating_avg');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('creator_profiles');
    }
};
