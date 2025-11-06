<?php

namespace Database\Factories;

use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\BrandProfile>
 */
class BrandProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $industries = ['fashion', 'tech', 'food_beverage', 'travel_tourism', 'health_fitness', 'beauty_cosmetics', 'retail', 'entertainment'];
        $categories = ['fashion', 'tech', 'food', 'travel', 'fitness', 'beauty', 'lifestyle', 'gaming'];

        return [
            'organization_id'              => Organization::factory(),
            'industry'                     => fake()->randomElement($industries),
            'company_size'                 => fake()->randomElement(['1-10', '11-50', '51-200', '201-500', '500+']),
            'target_audience'              => fake()->randomElement(['18-24', '25-34', '35-44', '45+']),
            'goals'                        => fake()->randomElements(['awareness', 'sales', 'engagement', 'leads'], rand(1, 3)),
            'typical_budget_range'         => fake()->randomElement(['under_10k', '10k_50k', '50k_100k', '100k_plus']),
            'preferred_creator_categories' => fake()->randomElements($categories, rand(2, 4)),
            'verified'                     => fake()->boolean(30), // 30% chance of being verified
        ];
    }

    /**
     * Indicate that the brand is verified.
     */
    public function verified(): static
    {
        return $this->state(fn (array $attributes) => [
            'verified' => true,
        ]);
    }
}
