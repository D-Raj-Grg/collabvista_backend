<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Service>
 */
class ServiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $platforms = ['TIKTOK', 'INSTAGRAM', 'YOUTUBE', 'FACEBOOK', 'TWITTER'];
        $categories = ['fashion', 'tech', 'food', 'travel', 'fitness', 'beauty', 'lifestyle', 'gaming'];

        $platform = fake()->randomElement($platforms);
        $category = fake()->randomElement($categories);

        $titles = [
            'TIKTOK'    => ['TikTok Short Video', 'TikTok Dance Challenge', 'Product Review TikTok', 'TikTok Duet Collab'],
            'INSTAGRAM' => ['Instagram Reel', 'Instagram Story Takeover', 'Instagram Post', 'IGTV Video'],
            'YOUTUBE'   => ['YouTube Video Review', 'YouTube Vlog Integration', 'YouTube Shorts', 'Dedicated YouTube Video'],
            'FACEBOOK'  => ['Facebook Post', 'Facebook Live Stream', 'Facebook Story'],
            'TWITTER'   => ['Twitter Thread', 'Twitter Post', 'Twitter Spaces'],
        ];

        return [
            'creator_id'   => User::factory()->create(['user_type' => 'CREATOR']),
            'workspace_id' => function (array $attributes) {
                return User::find($attributes['creator_id'])
                    ->accessibleOrganizations()
                    ->first()
                    ->workspaces()
                    ->first()
                    ->id;
            },
            'title'        => fake()->randomElement($titles[$platform] ?? ['Content Creation']),
            'description'  => fake()->paragraph(2),
            'category'     => $category,
            'platform'     => $platform,
            'deliverables' => [
                '1 high-quality ' . strtolower($platform) . ' video/post',
                'Content rights for 30 days',
                '1 round of revisions',
            ],
            'price'         => fake()->numberBetween(2000, 50000),
            'delivery_time' => fake()->randomElement([3, 5, 7, 10, 14]),
            'is_active'     => fake()->boolean(80), // 80% chance of being active
        ];
    }

    /**
     * Indicate that the service is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
