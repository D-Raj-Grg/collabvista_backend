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
        Schema::create('organization_wallet_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_wallet_id')->constrained()->onDelete('cascade');
            $table->string('type'); // CREDIT, DEBIT
            $table->decimal('amount', 15, 2);
            $table->decimal('balance_after', 15, 2);
            $table->string('description');
            $table->string('related_type')->nullable(); // Collaboration, Payment, etc.
            $table->unsignedBigInteger('related_id')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            // Indexes
            $table->index('organization_wallet_id');
            $table->index('type');
            $table->index(['related_type', 'related_id']);
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('organization_wallet_transactions');
    }
};
