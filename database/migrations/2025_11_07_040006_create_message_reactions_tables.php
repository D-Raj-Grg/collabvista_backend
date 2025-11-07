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
        // Message Reactions Table
        Schema::create('message_reactions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('message_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('emoji', 10)->comment('Emoji unicode or shortcode');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['message_id', 'user_id', 'emoji'], 'unique_reaction');
            $table->index('created_at');
        });

        // Reaction History Table (Audit Trail)
        Schema::create('reaction_history', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('reaction_id')->constrained('message_reactions')->cascadeOnDelete();
            $table->enum('action', ['added', 'removed'])->comment('What action was taken');
            $table->foreignId('actor_id')->constrained('users')->comment('Who performed the action');
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->comment('When the action happened');

            $table->index(['reaction_id', 'created_at']);
            $table->index('actor_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reaction_history');
        Schema::dropIfExists('message_reactions');
    }
};
