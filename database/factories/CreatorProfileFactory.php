<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CreatorProfile>
 */
class CreatorProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $categories = ['fashion', 'tech', 'food', 'travel', 'fitness', 'beauty', 'lifestyle', 'gaming'];
        $platforms = ['tiktok', 'instagram', 'youtube', 'facebook'];

        return [
            'user_id'         => User::factory()->create(['user_type' => 'CREATOR']),
            'organization_id' => function (array $attributes) {
                return User::find($attributes['user_id'])->accessibleOrganizations()->first()->id;
            },
            'bio'        => fake()->paragraph(3),
            'tagline'    => fake()->catchPhrase(),
            'categories' => fake()->randomElements($categories, rand(2, 4)),
            'platforms'  => [
                [
                    'platform'  => 'tiktok',
                    'handle'    => '@' . fake()->userName(),
                    'followers' => fake()->numberBetween(1000, 500000),
                    'url'       => 'https://tiktok.com/@' . fake()->userName(),
                ],
                [
                    'platform'  => 'instagram',
                    'handle'    => '@' . fake()->userName(),
                    'followers' => fake()->numberBetween(500, 300000),
                    'url'       => 'https://instagram.com/' . fake()->userName(),
                ],
            ],
            'location'        => fake()->randomElement(['Kathmandu', 'Pokhara', 'Lalitpur', 'Biratnagar', 'Bhaktapur']),
            'languages'       => ['Nepali', 'English'],
            'content_samples' => [
                'https://example.com/sample1.jpg',
                'https://example.com/sample2.jpg',
                'https://example.com/sample3.mp4',
            ],
            'hourly_rate'          => fake()->numberBetween(500, 5000),
            'project_rate'         => fake()->numberBetween(2000, 50000),
            'availability_status'  => fake()->randomElement(['AVAILABLE', 'BUSY', 'NOT_AVAILABLE']),
            'rating_avg'           => fake()->randomFloat(2, 3.5, 5.0),
            'total_collaborations' => fake()->numberBetween(0, 50),
        ];
    }
}
