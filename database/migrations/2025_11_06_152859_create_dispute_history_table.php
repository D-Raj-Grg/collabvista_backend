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
        Schema::create('dispute_history', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('collaboration_id');

            // Event tracking
            $table->enum('event_type', [
                'DISPUTE_RAISED',
                'ADMIN_ASSIGNED',
                'ADMIN_VIEWED',
                'EVIDENCE_ADDED',
                'NOTE_ADDED',
                'STATUS_CHANGED',
                'RESOLUTION_PROPOSED',
                'RESOLUTION_APPLIED',
                'APPEAL_FILED',
            ]);

            $table->unsignedBigInteger('actor_id'); // Who did this action
            $table->enum('actor_type', ['CREATOR', 'BRAND', 'ADMIN']);

            // Event data
            $table->json('event_data')->nullable(); // Flexible storage
            $table->text('description')->nullable(); // Human-readable

            // Metadata
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();

            $table->timestamps();

            $table->foreign('collaboration_id')->references('id')->on('collaborations')->onDelete('cascade');
            $table->foreign('actor_id')->references('id')->on('users')->onDelete('cascade');
            $table->index(['collaboration_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dispute_history');
    }
};
