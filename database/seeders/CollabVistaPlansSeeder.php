<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CollabVistaPlansSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Creates CollabVista-specific plans for Creators and Brands.
     */
    public function run(): void
    {
        $this->command->info('Starting CollabVista Plans Seeder...');

        // Step 1: Delete old generic plans
        $this->deleteOldPlans();

        // Step 2: Update early-bird plan to have unlimited limits
        $this->updateEarlyBirdPlan();

        // Step 3: Create 6 new CollabVista plans
        $this->createCollabVistaPlans();

        $this->command->info('✓ CollabVista plans seeded successfully!');
    }

    /**
     * Delete old generic SaaS plans.
     */
    private function deleteOldPlans(): void
    {
        $oldPlans = ['starter-yearly', 'pro-yearly', 'business-yearly'];

        foreach ($oldPlans as $slug) {
            // Delete plan limits first (foreign key constraint)
            DB::table('plan_limits')
                ->whereIn('plan_id', function ($query) use ($slug): void {
                    $query->select('id')
                        ->from('plans')
                        ->where('slug', $slug);
                })
                ->delete();

            // Delete the plan
            $deleted = DB::table('plans')->where('slug', $slug)->delete();

            if ($deleted) {
                $this->command->info("✓ Deleted old plan: {$slug}");
            }
        }
    }

    /**
     * Create or update early-bird plan with unlimited limits for beta users.
     */
    private function updateEarlyBirdPlan(): void
    {
        $plan = DB::table('plans')->where('slug', 'early-bird-lifetime')->first();

        if (!$plan) {
            // Create early-bird plan if it doesn't exist
            $planId = DB::table('plans')->insertGetId([
                'uuid'          => (string) Str::uuid(),
                'name'          => 'Early Bird',
                'slug'          => 'early-bird-lifetime',
                'user_type'     => 'GLOBAL',
                'description'   => 'Unlimited access for early beta users (first 3 months free)',
                'price'         => 0.00,
                'currency'      => 'NPR',
                'market'        => 'nepal',
                'max_price'     => 0.00,
                'billing_cycle' => 'lifetime',
                'priority'      => 999,
                'group'         => 'early_bird',
                'is_active'     => true,
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);

            $plan = DB::table('plans')->where('id', $planId)->first();
            $this->command->info('✓ Created early-bird plan');
        }

        // Update plan limits for early-bird to be unlimited
        $unlimitedLimits = [
            // Standard features
            'team_members'  => '-1',
            'workspaces'    => '-1',
            'organizations' => '-1',

            // CollabVista features
            'direct_messages_active'        => '-1',
            'campaigns_active'              => '-1',
            'services_active'               => '-1',
            'campaign_applications_monthly' => '-1',
            'platform_commission'           => '5', // 5% commission for early-bird
            'verified_badge'                => 'true',
            'analytics_access'              => 'true',
        ];

        foreach ($unlimitedLimits as $feature => $value) {
            // Check if feature exists
            $featureConfig = DB::table('plan_features')->where('feature', $feature)->first();

            if (!$featureConfig) {
                continue; // Skip if feature doesn't exist yet
            }

            // Update or insert limit
            DB::table('plan_limits')->updateOrInsert(
                ['plan_id' => $plan->id, 'feature' => $feature],
                [
                    'value'          => $value,
                    'type'           => $featureConfig->type,
                    'tracking_scope' => $featureConfig->tracking_scope,
                    'updated_at'     => now(),
                    'created_at'     => now(),
                ]
            );
        }

        $this->command->info('✓ Updated early-bird plan with unlimited limits');
    }

    /**
     * Create 6 new CollabVista plans with user-type specificity.
     */
    private function createCollabVistaPlans(): void
    {
        $plans = [
            // ===== CREATOR PLANS =====
            [
                'name'          => 'Free',
                'slug'          => 'free-creator',
                'user_type'     => 'CREATOR',
                'description'   => 'Perfect for creators starting their journey on CollabVista',
                'price'         => 0,
                'currency'      => 'NPR',
                'market'        => 'NP',
                'billing_cycle' => 'yearly',
                'priority'      => 100,
                'group'         => 'creator',
                'limits'        => [
                    'direct_messages_active'        => '3',
                    'services_active'               => '3',
                    'campaign_applications_monthly' => '3',
                    'platform_commission'           => '15',
                    'team_members'                  => '1',
                    'workspaces'                    => '1',
                    'organizations'                 => '1',
                    'verified_badge'                => 'false',
                    'analytics_access'              => 'false',
                ],
            ],
            [
                'name'          => 'Pro',
                'slug'          => 'pro-creator',
                'user_type'     => 'CREATOR',
                'description'   => 'For professional creators ready to scale their content business',
                'price'         => 1999,
                'currency'      => 'NPR',
                'market'        => 'NP',
                'billing_cycle' => 'yearly',
                'priority'      => 200,
                'group'         => 'creator',
                'limits'        => [
                    'direct_messages_active'        => '10',
                    'services_active'               => '10',
                    'campaign_applications_monthly' => '10',
                    'platform_commission'           => '10',
                    'team_members'                  => '5',
                    'workspaces'                    => '5',
                    'organizations'                 => '2',
                    'verified_badge'                => 'true',
                    'analytics_access'              => 'true',
                ],
            ],
            [
                'name'          => 'Business',
                'slug'          => 'business-creator',
                'user_type'     => 'CREATOR',
                'description'   => 'Unlimited power for creator agencies and content teams',
                'price'         => 2999,
                'currency'      => 'NPR',
                'market'        => 'NP',
                'billing_cycle' => 'yearly',
                'priority'      => 300,
                'group'         => 'creator',
                'limits'        => [
                    'direct_messages_active'        => '-1',
                    'services_active'               => '-1',
                    'campaign_applications_monthly' => '-1',
                    'platform_commission'           => '7',
                    'team_members'                  => '50',
                    'workspaces'                    => '20',
                    'organizations'                 => '10',
                    'verified_badge'                => 'true',
                    'analytics_access'              => 'true',
                ],
            ],

            // ===== BRAND PLANS =====
            [
                'name'          => 'Free',
                'slug'          => 'free-brand',
                'user_type'     => 'BRAND',
                'description'   => 'Get started with your first creator collaborations',
                'price'         => 0,
                'currency'      => 'NPR',
                'market'        => 'NP',
                'billing_cycle' => 'yearly',
                'priority'      => 100,
                'group'         => 'brand',
                'limits'        => [
                    'direct_messages_active' => '3',
                    'campaigns_active'       => '3',
                    'platform_commission'    => '15',
                    'team_members'           => '1',
                    'workspaces'             => '1',
                    'organizations'          => '1',
                    'verified_badge'         => 'false',
                    'analytics_access'       => 'false',
                ],
            ],
            [
                'name'          => 'Pro',
                'slug'          => 'pro-brand',
                'user_type'     => 'BRAND',
                'description'   => 'Run multiple campaigns and collaborate with more creators',
                'price'         => 1999,
                'currency'      => 'NPR',
                'market'        => 'NP',
                'billing_cycle' => 'yearly',
                'priority'      => 200,
                'group'         => 'brand',
                'limits'        => [
                    'direct_messages_active' => '10',
                    'campaigns_active'       => '10',
                    'platform_commission'    => '10',
                    'team_members'           => '5',
                    'workspaces'             => '5',
                    'organizations'          => '2',
                    'verified_badge'         => 'true',
                    'analytics_access'       => 'true',
                ],
            ],
            [
                'name'          => 'Business',
                'slug'          => 'business-brand',
                'user_type'     => 'BRAND',
                'description'   => 'Enterprise-grade features for large marketing teams',
                'price'         => 5999,
                'currency'      => 'NPR',
                'market'        => 'NP',
                'billing_cycle' => 'yearly',
                'priority'      => 300,
                'group'         => 'brand',
                'limits'        => [
                    'direct_messages_active' => '-1',
                    'campaigns_active'       => '-1',
                    'platform_commission'    => '7',
                    'team_members'           => '50',
                    'workspaces'             => '20',
                    'organizations'          => '10',
                    'verified_badge'         => 'true',
                    'analytics_access'       => 'true',
                ],
            ],
        ];

        foreach ($plans as $planData) {
            $this->createPlan($planData);
        }
    }

    /**
     * Create a single plan with its limits.
     */
    private function createPlan(array $planData): void
    {
        $limits = $planData['limits'];
        unset($planData['limits']);

        // Check if plan already exists
        $existingPlan = DB::table('plans')->where('slug', $planData['slug'])->first();

        if ($existingPlan) {
            // Update existing plan
            DB::table('plans')
                ->where('slug', $planData['slug'])
                ->update(array_merge($planData, [
                    'updated_at' => now(),
                ]));
            $this->command->info("✓ Updated plan: {$planData['slug']} (NPR {$planData['price']}/year)");
            $planId = $existingPlan->id;
        } else {
            // Insert plan
            $planId = DB::table('plans')->insertGetId(
                array_merge($planData, [
                    'uuid'       => (string) Str::uuid(),
                    'is_active'  => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );

            $this->command->info("✓ Created plan: {$planData['slug']} (NPR {$planData['price']}/year)");
        }

        // Insert plan limits
        foreach ($limits as $feature => $value) {
            $featureConfig = DB::table('plan_features')->where('feature', $feature)->first();

            if (!$featureConfig) {
                $this->command->warn("  ⚠ Feature not found: {$feature} (skipping)");

                continue;
            }

            // Insert or update limit
            DB::table('plan_limits')->updateOrInsert(
                ['plan_id' => $planId, 'feature' => $feature],
                [
                    'value'          => $value,
                    'type'           => $featureConfig->type,
                    'tracking_scope' => $featureConfig->tracking_scope,
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ]
            );
        }
    }
}
