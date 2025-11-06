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
        Schema::create('messages', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();

            // Collaboration this message belongs to
            $table->foreignId('collaboration_id')->constrained('collaborations')->cascadeOnDelete();

            // Sender and receiver
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('receiver_id')->constrained('users')->cascadeOnDelete();

            // Message content
            $table->text('message');

            // Attachments (JSON array of file URLs)
            $table->json('attachments')->nullable()->comment('Array of attachment URLs');

            // Read status
            $table->timestamp('read_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index('collaboration_id');
            $table->index('sender_id');
            $table->index('receiver_id');
            $table->index('read_at');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
