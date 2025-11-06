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
        Schema::create('username_history', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('old_username', 30)->nullable(); // null for first-time generation
            $table->string('new_username', 30);
            $table->string('changed_by')->default('user'); // 'user', 'system', 'admin'
            $table->ipAddress('ip_address')->nullable();
            $table->timestamp('changed_at');

            $table->index(['user_id', 'changed_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('username_history');
    }
};
