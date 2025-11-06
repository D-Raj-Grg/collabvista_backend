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
        Schema::table('messages', function (Blueprint $table): void {
            // Make sender_id and receiver_id nullable for system messages
            $table->foreignId('sender_id')->nullable()->change();
            $table->foreignId('receiver_id')->nullable()->change();

            // Add is_system flag
            $table->boolean('is_system')->default(false)->after('receiver_id');

            // Add composite indexes for brand-creator pair queries
            $table->index(['sender_id', 'receiver_id'], 'messages_sender_receiver_index');
            $table->index(['receiver_id', 'sender_id'], 'messages_receiver_sender_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table): void {
            // Remove indexes
            $table->dropIndex('messages_sender_receiver_index');
            $table->dropIndex('messages_receiver_sender_index');

            // Remove is_system column
            $table->dropColumn('is_system');

            // Make sender_id and receiver_id required again
            $table->foreignId('sender_id')->nullable(false)->change();
            $table->foreignId('receiver_id')->nullable(false)->change();
        });
    }
};
