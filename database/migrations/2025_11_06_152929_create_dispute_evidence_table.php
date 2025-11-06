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
        Schema::create('dispute_evidence', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('collaboration_id');

            // Who submitted this evidence
            $table->unsignedBigInteger('submitted_by');
            $table->enum('submitted_by_party', ['CREATOR', 'BRAND', 'ADMIN']);

            // Evidence type
            $table->enum('evidence_type', [
                'MESSAGE_SCREENSHOT',
                'DELIVERABLE_FILE',
                'COMMUNICATION_LOG',
                'CONTRACT_DOCUMENT',
                'PAYMENT_PROOF',
                'TIMELINE_SCREENSHOT',
                'VIDEO_PROOF',
                'OTHER',
            ]);

            // File details
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->string('file_mime_type')->nullable();
            $table->unsignedBigInteger('file_size')->nullable(); // bytes

            // Text evidence
            $table->text('description')->nullable();
            $table->text('notes')->nullable();

            // Metadata
            $table->json('metadata')->nullable(); // flexible data
            $table->boolean('is_verified_by_admin')->default(false);
            $table->timestamp('verified_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('collaboration_id')->references('id')->on('collaborations')->onDelete('cascade');
            $table->foreign('submitted_by')->references('id')->on('users')->onDelete('cascade');
            $table->index(['collaboration_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dispute_evidence');
    }
};
