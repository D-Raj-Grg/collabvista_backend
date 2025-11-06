<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Cleanup Orphaned Files Job.
 *
 * Removes uploaded files that are not linked to any database record after 24 hours.
 * This prevents storage bloat from abandoned uploads (e.g., user uploads file but never saves the form).
 *
 * **Usage**: Schedule this job to run daily via Laravel's task scheduler.
 *
 * **Safety**: Only deletes files older than 24 hours that don't appear in:
 * - creator_profiles.profile_image
 * - creator_profiles.content_samples (JSON array)
 * - brand_profiles (logo/images)
 * - campaigns.brief_document
 * - collaborations.deliverables (JSON array)
 * - messages.attachments (JSON array)
 */
class CleanupOrphanedFilesJob implements ShouldQueue
{
    use Queueable;

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $deletedCount = 0;
        $disk = Storage::disk('public');

        // Get all uploaded files from storage
        $allFiles = $disk->allFiles('uploads');

        foreach ($allFiles as $filePath) {
            // Check if file is older than 24 hours
            $fileAge = now()->timestamp - $disk->lastModified($filePath);
            if ($fileAge < 86400) { // 24 hours in seconds
                continue;
            }

            // Check if file is referenced in database
            if ($this->isFileReferenced($filePath)) {
                continue;
            }

            // File is orphaned, delete it
            if ($disk->delete($filePath)) {
                $deletedCount++;
                Log::info("Deleted orphaned file: {$filePath}");
            }
        }

        Log::info("Cleaned up {$deletedCount} orphaned files");
    }

    /**
     * Check if file is referenced in any database table.
     */
    private function isFileReferenced(string $filePath): bool
    {
        // Check creator_profiles.profile_image
        if (DB::table('creator_profiles')->where('profile_image', $filePath)->exists()) {
            return true;
        }

        // Check creator_profiles.content_samples (JSON array)
        if (DB::table('creator_profiles')
            ->whereRaw('JSON_CONTAINS(content_samples, ?)', [json_encode($filePath)])
            ->exists()) {
            return true;
        }

        // Check brand_profiles (assuming they might have logo field)
        if (DB::table('brand_profiles')->where('logo', $filePath)->exists()) {
            return true;
        }

        // Check campaigns.brief_document
        if (DB::table('campaigns')->where('brief_document', $filePath)->exists()) {
            return true;
        }

        // Check collaborations.deliverables (JSON array)
        if (DB::table('collaborations')
            ->whereRaw('JSON_CONTAINS(deliverables, ?)', [json_encode($filePath)])
            ->exists()) {
            return true;
        }

        // Check messages.attachments (JSON array)
        if (DB::table('messages')
            ->whereRaw('JSON_CONTAINS(attachments, ?)', [json_encode($filePath)])
            ->exists()) {
            return true;
        }

        return false;
    }
}
