<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CollabVistaFeaturesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Adds CollabVista-specific features for creator-brand marketplace.
     */
    public function run(): void
    {
        // Define CollabVista-specific features
        $features = [
            // Team & Organization Management
            [
                'feature'        => 'team_members',
                'name'           => 'Team Members',
                'description'    => 'Number of team members per organization',
                'type'           => 'limit',
                'period'         => 'lifetime',
                'category'       => 'organization',
                'tracking_scope' => 'organization',
                'display_order'  => 1,
            ],
            [
                'feature'        => 'workspaces',
                'name'           => 'Workspaces',
                'description'    => 'Number of workspaces per organization',
                'type'           => 'limit',
                'period'         => 'lifetime',
                'category'       => 'organization',
                'tracking_scope' => 'organization',
                'display_order'  => 2,
            ],
            [
                'feature'        => 'organizations',
                'name'           => 'Organizations',
                'description'    => 'Number of organizations a user can create or join',
                'type'           => 'limit',
                'period'         => 'lifetime',
                'category'       => 'organization',
                'tracking_scope' => 'organization',
                'display_order'  => 3,
            ],

            // Direct Messages
            [
                'feature'        => 'direct_messages_active',
                'name'           => 'Active Direct Messages',
                'description'    => 'Number of concurrent active DM conversations',
                'type'           => 'limit',
                'period'         => 'monthly',
                'category'       => 'communication',
                'tracking_scope' => 'organization',
                'display_order'  => 10,
            ],

            // Campaigns (Brand only)
            [
                'feature'        => 'campaigns_active',
                'name'           => 'Active Campaigns',
                'description'    => 'Number of active campaigns (Brand only)',
                'type'           => 'limit',
                'period'         => 'lifetime',
                'category'       => 'campaigns',
                'tracking_scope' => 'organization',
                'display_order'  => 11,
            ],

            // Services (Creator only)
            [
                'feature'        => 'services_active',
                'name'           => 'Active Services',
                'description'    => 'Number of active services offered (Creator only)',
                'type'           => 'limit',
                'period'         => 'lifetime',
                'category'       => 'services',
                'tracking_scope' => 'organization',
                'display_order'  => 12,
            ],

            // Campaign Applications (Creator only)
            [
                'feature'        => 'campaign_applications_monthly',
                'name'           => 'Monthly Campaign Applications',
                'description'    => 'Number of campaign applications per month (Creator only)',
                'type'           => 'limit',
                'period'         => 'monthly',
                'category'       => 'applications',
                'tracking_scope' => 'organization',
                'display_order'  => 13,
            ],

            // Platform Commission
            [
                'feature'        => 'platform_commission',
                'name'           => 'Platform Commission',
                'description'    => 'Platform commission percentage (7-15%)',
                'type'           => 'limit',
                'period'         => 'lifetime',
                'category'       => 'pricing',
                'tracking_scope' => 'organization',
                'display_order'  => 14,
            ],

            // Verified Badge
            [
                'feature'        => 'verified_badge',
                'name'           => 'Verified Badge',
                'description'    => 'Display verified checkmark on profile',
                'type'           => 'boolean',
                'period'         => 'lifetime',
                'category'       => 'branding',
                'tracking_scope' => 'organization',
                'display_order'  => 15,
            ],

            // Analytics Access
            [
                'feature'        => 'analytics_access',
                'name'           => 'Analytics Dashboard',
                'description'    => 'Access to analytics and insights dashboard',
                'type'           => 'boolean',
                'period'         => 'lifetime',
                'category'       => 'features',
                'tracking_scope' => 'organization',
                'display_order'  => 16,
            ],
        ];

        // Insert features if they don't exist
        foreach ($features as $feature) {
            $exists = DB::table('plan_features')
                ->where('feature', $feature['feature'])
                ->exists();

            if (!$exists) {
                DB::table('plan_features')->insert(
                    array_merge($feature, [
                        'is_active'  => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ])
                );

                $this->command->info("✓ Added feature: {$feature['feature']}");
            } else {
                $this->command->comment("⊘ Feature already exists: {$feature['feature']}");
            }
        }

        $this->command->info('CollabVista features seeded successfully!');
    }
}
