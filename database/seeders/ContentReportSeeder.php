<?php

namespace Database\Seeders;

use App\Models\ContentReport;
use App\Models\User;
use Illuminate\Database\Seeder;

class ContentReportSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::all();

        if ($users->count() < 3) {
            $this->command->warn('Not enough users to create content reports. Please run UserSeeder first.');

            return;
        }

        $targetTypes = ['USER', 'SERVICE', 'CAMPAIGN', 'COLLABORATION', 'MESSAGE'];
        $statuses = ['PENDING', 'REVIEWED', 'ACTIONED', 'DISMISSED'];
        $actions = ['REMOVED', 'WARNING_ISSUED', 'DISMISSED'];

        // Create 20 sample reports
        for ($i = 0; $i < 20; $i++) {
            $status = fake()->randomElement($statuses);
            $isReviewed = in_array($status, ['REVIEWED', 'ACTIONED', 'DISMISSED']);

            ContentReport::create([
                'reporter_id'  => $users->random()->id,
                'target_type'  => fake()->randomElement($targetTypes),
                'target_id'    => fake()->numberBetween(1, 100),
                'reason'       => fake()->paragraph(),
                'evidence'     => fake()->boolean(30) ? fake()->url() : null,
                'status'       => $status,
                'reviewed_by'  => $isReviewed ? $users->random()->id : null,
                'review_notes' => $isReviewed ? fake()->sentence(20) : null,
                'action_taken' => $isReviewed && $status !== 'REVIEWED' ? fake()->randomElement($actions) : null,
            ]);
        }

        $this->command->info('Created 20 content reports');
    }
}
