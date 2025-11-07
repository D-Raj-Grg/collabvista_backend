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
        Schema::create('content_reports', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('reporter_id');
            $table->string('target_type'); // USER, SERVICE, CAMPAIGN, COLLABORATION, MESSAGE
            $table->unsignedBigInteger('target_id');
            $table->text('reason');
            $table->text('evidence')->nullable();
            $table->enum('status', ['PENDING', 'REVIEWED', 'ACTIONED', 'DISMISSED'])->default('PENDING');
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->text('review_notes')->nullable();
            $table->enum('action_taken', ['REMOVED', 'WARNING_ISSUED', 'DISMISSED'])->nullable();
            $table->timestamps();

            $table->foreign('reporter_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('reviewed_by')->references('id')->on('users')->nullOnDelete();

            $table->index(['target_type', 'target_id']);
            $table->index('status');
            $table->index('reporter_id');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('content_reports');
    }
};
