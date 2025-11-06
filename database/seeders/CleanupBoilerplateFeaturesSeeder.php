<?php

namespace Database\Seeders;

use App\Models\PlanFeature;
use App\Models\PlanLimit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Remove old boilerplate features that aren't relevant to CollabVista.
 */
class CleanupBoilerplateFeaturesSeeder extends Seeder
{
    /**
     * Old boilerplate features to remove.
     */
    private array $boilerplateFeaturesToRemove = [
        'connections_per_workspace',
        'api_rate_limit',
        'unique_visitors',
        'data_retention_days',
        'priority_support',
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $this->info('🧹 Cleaning up old boilerplate features...');

            // 1. Remove limits for these features from all plans
            $deletedLimits = PlanLimit::whereIn('feature', $this->boilerplateFeaturesToRemove)->delete();
            $this->info("   ✓ Removed {$deletedLimits} plan limits for boilerplate features");

            // 2. Remove the features themselves
            $deletedFeatures = PlanFeature::whereIn('feature', $this->boilerplateFeaturesToRemove)->delete();
            $this->info("   ✓ Removed {$deletedFeatures} boilerplate features");

            $this->info('✅ Cleanup complete!');
            $this->info('');
            $this->info('Remaining features are CollabVista-specific:');
            $remainingFeatures = PlanFeature::pluck('name', 'feature')->toArray();
            foreach ($remainingFeatures as $feature => $name) {
                $this->info("   • {$name} ({$feature})");
            }
        });

        Log::info('Boilerplate features cleaned up', [
            'removed_features' => $this->boilerplateFeaturesToRemove,
        ]);
    }

    /**
     * Helper to output colored info.
     */
    private function info(string $message): void
    {
        $this->command->info($message);
    }
}
