<?php

namespace App\Console\Commands;

use App\Models\BrandProfile;
use App\Models\Collaboration;
use App\Models\CreatorProfile;
use Illuminate\Console\Command;

class RecalculateRatings extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ratings:recalculate {--type=all : Type of ratings to recalculate (all|creator|brand)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Recalculate average ratings and total reviews for creators and brands';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $type = $this->option('type');

        $this->info('Starting rating recalculation...');

        if (in_array($type, ['all', 'creator'])) {
            $this->recalculateCreatorRatings();
        }

        if (in_array($type, ['all', 'brand'])) {
            $this->recalculateBrandRatings();
        }

        $this->info('✅ Rating recalculation completed successfully!');

        return Command::SUCCESS;
    }

    /**
     * Recalculate ratings for all creators.
     */
    protected function recalculateCreatorRatings(): void
    {
        $this->info('Recalculating creator ratings...');

        $creatorProfiles = CreatorProfile::with('user')->get();
        $bar = $this->output->createProgressBar($creatorProfiles->count());

        $updated = 0;

        foreach ($creatorProfiles as $profile) {
            $ratings = Collaboration::where('creator_id', $profile->user_id)
                ->where('status', 'COMPLETED')
                ->whereNotNull('creator_rating')
                ->pluck('creator_rating');

            if ($ratings->count() > 0) {
                $averageRating = round((float) $ratings->avg(), 2);
                $totalReviews = $ratings->count();

                $profile->update([
                    'rating_avg'    => $averageRating,
                    'total_reviews' => $totalReviews,
                ]);

                $updated++;
            } else {
                // Reset to zero if no ratings
                $profile->update([
                    'rating_avg'    => 0,
                    'total_reviews' => 0,
                ]);
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("Updated {$updated} creator profiles with ratings.");
    }

    /**
     * Recalculate ratings for all brands.
     */
    protected function recalculateBrandRatings(): void
    {
        $this->info('Recalculating brand ratings...');

        $brandProfiles = BrandProfile::with('organization')->get();
        $bar = $this->output->createProgressBar($brandProfiles->count());

        $updated = 0;

        foreach ($brandProfiles as $profile) {
            $ratings = Collaboration::where('brand_id', $profile->organization_id)
                ->where('status', 'COMPLETED')
                ->whereNotNull('brand_rating')
                ->pluck('brand_rating');

            if ($ratings->count() > 0) {
                $averageRating = round((float) $ratings->avg(), 2);
                $totalReviews = $ratings->count();

                $profile->update([
                    'rating_avg'    => $averageRating,
                    'total_reviews' => $totalReviews,
                ]);

                $updated++;
            } else {
                // Reset to zero if no ratings
                $profile->update([
                    'rating_avg'    => 0,
                    'total_reviews' => 0,
                ]);
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("Updated {$updated} brand profiles with ratings.");
    }
}
