<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\UserWarning;
use Illuminate\Database\Seeder;

class UserWarningSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::all();

        if ($users->count() < 3) {
            $this->command->warn('Not enough users to create warnings. Please run UserSeeder first.');

            return;
        }

        $severities = ['LOW', 'MEDIUM', 'HIGH'];
        $reasons = [
            'Inappropriate content posted',
            'Violation of community guidelines',
            'Spam or misleading information',
            'Harassment or abusive behavior',
            'Copyright infringement',
            'Fake or fraudulent activity',
            'Multiple complaints from other users',
            'Terms of service violation',
        ];

        // Create 15 sample warnings
        for ($i = 0; $i < 15; $i++) {
            UserWarning::create([
                'user_id'   => $users->random()->id,
                'issued_by' => $users->random()->id,
                'reason'    => fake()->randomElement($reasons) . '. ' . fake()->sentence(15),
                'severity'  => fake()->randomElement($severities),
            ]);
        }

        $this->command->info('Created 15 user warnings');
    }
}
