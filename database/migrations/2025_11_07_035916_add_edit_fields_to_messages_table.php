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
            $table->timestamp('edited_at')->nullable()->after('read_at');
            $table->integer('edit_count')->default(0)->after('edited_at');
            $table->boolean('is_evidence_locked')->default(false)->after('edit_count')->comment('Locked for dispute evidence preservation');

            $table->index(['collaboration_id', 'is_evidence_locked']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table): void {
            $table->dropIndex(['collaboration_id', 'is_evidence_locked']);
            $table->dropColumn(['edited_at', 'edit_count', 'is_evidence_locked']);
        });
    }
};
