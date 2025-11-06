<?php

namespace Database\Factories;

use App\Models\Campaign;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Collaboration>
 */
class CollaborationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $statuses = ['PENDING', 'ACCEPTED', 'IN_PROGRESS', 'DELIVERED', 'COMPLETED', 'CANCELLED'];
        $paymentStatuses = ['PENDING', 'ESCROWED', 'RELEASED', 'REFUNDED'];

        return [
            'campaign_id'       => fake()->boolean(70) ? Campaign::factory() : null,
            'creator_id'        => User::factory()->create(['user_type' => 'CREATOR']),
            'brand_id'          => Organization::factory(),
            'service_id'        => null, // Can be linked manually if needed
            'brief'             => fake()->paragraph(3),
            'deliverables'      => null, // Populated after status becomes DELIVERED
            'agreed_price'      => fake()->numberBetween(5000, 100000),
            'deadline'          => fake()->dateTimeBetween('now', '+2 months'),
            'status'            => fake()->randomElement($statuses),
            'payment_status'    => fake()->randomElement($paymentStatuses),
            'payment_id'        => null,
            'allowed_revisions' => fake()->randomElement([1, 2, 3]),
            'revision_count'    => 0,
            'creator_rating'    => null,
            'brand_rating'      => null,
            'creator_review'    => null,
            'brand_review'      => null,
            'admin_notes'       => null,
        ];
    }

    /**
     * Indicate that the collaboration is pending.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status'         => 'PENDING',
            'payment_status' => 'PENDING',
        ]);
    }

    /**
     * Indicate that the collaboration is accepted.
     */
    public function accepted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status'         => 'ACCEPTED',
            'payment_status' => 'PENDING',
        ]);
    }

    /**
     * Indicate that the collaboration is completed with ratings.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status'         => 'COMPLETED',
            'payment_status' => 'RELEASED',
            'creator_rating' => fake()->numberBetween(4, 5),
            'brand_rating'   => fake()->numberBetween(4, 5),
            'creator_review' => fake()->optional()->sentence(10),
            'brand_review'   => fake()->optional()->sentence(10),
        ]);
    }
}
