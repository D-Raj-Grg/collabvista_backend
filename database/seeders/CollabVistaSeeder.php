<?php

namespace Database\Seeders;

use App\Models\BrandProfile;
use App\Models\Campaign;
use App\Models\Collaboration;
use App\Models\CreatorProfile;
use App\Models\Organization;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;

class CollabVistaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * ⚠️ MANUAL TESTING ONLY - Not run automatically by DatabaseSeeder
     *
     * Usage: php artisan db:seed --class=CollabVistaSeeder
     *
     * Generates test data for CollabVista:
     * - 10 creators with profiles and services
     * - 5 brands with profiles and campaigns
     * - 10 sample collaborations
     *
     * Note: This adds data to existing database. To reset completely:
     * php artisan migrate:fresh --seed (⚠️ DELETES ALL DATA)
     */
    public function run(): void
    {
        $this->command->info('🎨 Seeding CollabVista test data...');

        // Create 10 Creators with profiles and services
        $this->command->info('📸 Creating 10 creators...');
        $creators = collect();

        for ($i = 1; $i <= 10; $i++) {
            // Create creator profile (automatically creates user)
            $creatorProfile = CreatorProfile::factory()->create();
            $creator = $creatorProfile->user;

            $creators->push($creator);

            // Each creator gets 2-4 services
            $serviceCount = rand(2, 4);
            Service::factory($serviceCount)->create([
                'creator_id'   => $creator->id,
                'workspace_id' => $creator->accessibleOrganizations()->first()->workspaces()->first()->id,
            ]);

            $this->command->info("  ✓ Created creator: {$creator->first_name} {$creator->last_name} with {$serviceCount} services");
        }

        // Create 5 Brands with profiles and campaigns
        $this->command->info('🏢 Creating 5 brands...');
        $brands = collect();

        for ($i = 1; $i <= 5; $i++) {
            // Create brand organization
            $organization = Organization::factory()->create();

            // Create brand profile
            BrandProfile::factory()->create([
                'organization_id' => $organization->id,
            ]);

            $brands->push($organization);

            // Each brand gets 1-3 campaigns
            $campaignCount = rand(1, 3);
            Campaign::factory($campaignCount)->create([
                'brand_id'     => $organization->id,
                'workspace_id' => $organization->workspaces()->first()->id,
            ]);

            $this->command->info("  ✓ Created brand: {$organization->name} with {$campaignCount} campaigns");
        }

        // Create 10 sample collaborations
        $this->command->info('🤝 Creating 10 sample collaborations...');

        foreach ($brands as $index => $brand) {
            // Each brand has 2 collaborations
            for ($i = 0; $i < 2; $i++) {
                $creator = $creators->random();
                $campaign = $brand->campaigns->random();

                $collaboration = Collaboration::factory()->create([
                    'creator_id'  => $creator->id,
                    'brand_id'    => $brand->id,
                    'campaign_id' => $campaign->id,
                ]);

                $this->command->info("  ✓ Created collaboration #{$collaboration->id} ({$collaboration->status})");
            }
        }

        $this->command->info('✅ CollabVista seeding completed!');
        $this->command->newLine();
        $this->command->info('Summary:');
        $this->command->info("  • {$creators->count()} creators created");
        $this->command->info("  • {$brands->count()} brands created");
        $this->command->info('  • ' . Service::count() . ' services created');
        $this->command->info('  • ' . Campaign::count() . ' campaigns created');
        $this->command->info('  • ' . Collaboration::count() . ' collaborations created');
    }
}
