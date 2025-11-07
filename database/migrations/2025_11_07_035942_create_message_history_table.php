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
        Schema::create('message_history', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('message_id')->constrained()->cascadeOnDelete();
            $table->text('content_snapshot')->comment('Message content at this version');
            $table->integer('version')->comment('1 = original, 2 = first edit, etc.');
            $table->foreignId('edited_by')->constrained('users');
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->string('edit_reason')->nullable()->comment('Optional: why message was edited');
            $table->timestamp('created_at')->comment('When this edit happened');

            $table->index(['message_id', 'version']);
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('message_history');
    }
};
