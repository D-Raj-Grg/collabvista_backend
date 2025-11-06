<?php

namespace Database\Factories;

use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Campaign>
 */
class CampaignFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $categories = ['fashion', 'tech', 'food', 'travel', 'fitness', 'beauty', 'lifestyle', 'gaming'];
        $statuses = ['DRAFT', 'OPEN', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED'];

        return [
            'brand_id'     => Organization::factory(),
            'workspace_id' => function (array $attributes) {
                return Organization::find($attributes['brand_id'])
                    ->workspaces()
                    ->first()
                    ->id;
            },
            'title'           => fake()->catchPhrase() . ' Campaign',
            'description'     => fake()->paragraph(3),
            'brief_document'  => fake()->boolean(50) ? 'uploads/campaigns/brief_' . fake()->uuid() . '.pdf' : null,
            'category'        => fake()->randomElement($categories),
            'budget_min'      => $min = fake()->numberBetween(10000, 50000),
            'budget_max'      => $min + fake()->numberBetween(20000, 100000),
            'deadline'        => fake()->dateTimeBetween('now', '+3 months'),
            'target_creators' => [
                'categories'    => fake()->randomElements($categories, rand(1, 3)),
                'min_followers' => fake()->randomElement([1000, 5000, 10000, 50000]),
                'platforms'     => fake()->randomElements(['tiktok', 'instagram', 'youtube'], rand(1, 2)),
            ],
            'status' => fake()->randomElement($statuses),
        ];
    }

    /**
     * Indicate that the campaign is a draft.
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'DRAFT',
        ]);
    }

    /**
     * Indicate that the campaign is open.
     */
    public function open(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'OPEN',
        ]);
    }

    /**
     * Indicate that the campaign is completed.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'COMPLETED',
        ]);
    }
}
