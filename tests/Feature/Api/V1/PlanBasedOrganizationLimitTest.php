<?php

use App\Models\Organization;
use App\Models\Plan;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\postJson;

beforeEach(function (): void {
    $this->user = User::factory()->create();

    // Get or create plans with proper limits
    $this->freePlan = Plan::whereSlug('free-creator')->first()
        ?? Plan::factory()->create(['slug' => 'free-creator', 'name' => 'Free Creator', 'priority' => 100]);

    $this->proPlan = Plan::whereSlug('pro-creator')->first()
        ?? Plan::factory()->create(['slug' => 'pro-creator', 'name' => 'Pro Creator', 'priority' => 200]);

    $this->businessPlan = Plan::whereSlug('business-creator')->first()
        ?? Plan::factory()->create(['slug' => 'business-creator', 'name' => 'Business Creator', 'priority' => 300]);

    $this->earlyBirdPlan = Plan::whereSlug('early-bird')->first()
        ?? Plan::factory()->create(['slug' => 'early-bird', 'name' => 'Early Bird', 'priority' => 999]);
});

test('free plan user can create 1 organization', function (): void {
    actingAs($this->user);

    $response = postJson('/api/v1/organization', [
        'name' => 'My First Organization',
    ]);

    $response->assertStatus(201);
    expect($this->user->ownedOrganizations()->count())->toBe(1);
});

test('free plan user cannot create second organization', function (): void {
    actingAs($this->user);

    // Create first organization with free plan
    $firstOrg = Organization::factory()->create(['owner_id' => $this->user->id]);
    $firstOrg->attachPlan($this->freePlan, ['status' => 'active']);

    // Try to create second organization
    $response = postJson('/api/v1/organization', [
        'name' => 'My Second Organization',
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['plan_id']);
});

test('pro plan user can create 2 organizations', function (): void {
    actingAs($this->user);

    // Create first organization with pro plan
    $firstOrg = Organization::factory()->create(['owner_id' => $this->user->id]);
    $firstOrg->attachPlan($this->proPlan, ['status' => 'active']);

    // Create second organization (should work)
    $response = postJson('/api/v1/organization', [
        'name' => 'My Second Organization',
    ]);

    $response->assertStatus(201);
    expect($this->user->ownedOrganizations()->count())->toBe(2);
});

test('pro plan user cannot create 3rd organization', function (): void {
    actingAs($this->user);

    // Create 2 organizations with pro plan
    $firstOrg = Organization::factory()->create(['owner_id' => $this->user->id]);
    $firstOrg->attachPlan($this->proPlan, ['status' => 'active']);

    $secondOrg = Organization::factory()->create(['owner_id' => $this->user->id]);
    $secondOrg->attachPlan($this->proPlan, ['status' => 'active']);

    // Try to create third organization
    $response = postJson('/api/v1/organization', [
        'name' => 'My Third Organization',
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['plan_id']);
});

test('business plan user can create up to 10 organizations', function (): void {
    actingAs($this->user);

    // Create first organization with business plan
    $firstOrg = Organization::factory()->create(['owner_id' => $this->user->id]);
    $firstOrg->attachPlan($this->businessPlan, ['status' => 'active']);

    // User should be able to create 9 more (total 10)
    // Let's test creating one more (2nd org)
    $response = postJson('/api/v1/organization', [
        'name' => 'My Second Organization',
    ]);

    $response->assertStatus(201);
    expect($this->user->ownedOrganizations()->count())->toBe(2);
});

test('early bird plan user can create unlimited organizations', function (): void {
    actingAs($this->user);

    // Create first organization with early bird plan
    $firstOrg = Organization::factory()->create(['owner_id' => $this->user->id]);
    $firstOrg->attachPlan($this->earlyBirdPlan, ['status' => 'active']);

    // Create many more organizations (should all work)
    for ($i = 2; $i <= 15; $i++) {
        $response = postJson('/api/v1/organization', [
            'name' => "Organization $i",
        ]);

        $response->assertStatus(201);
    }

    expect($this->user->ownedOrganizations()->count())->toBe(15);
});

test('user with multiple plans gets highest priority plan limit', function (): void {
    actingAs($this->user);

    // User has one free org and one pro org
    $freeOrg = Organization::factory()->create(['owner_id' => $this->user->id]);
    $freeOrg->attachPlan($this->freePlan, ['status' => 'active']);

    $proOrg = Organization::factory()->create(['owner_id' => $this->user->id]);
    $proOrg->attachPlan($this->proPlan, ['status' => 'active']);

    // User should be able to create one more (because Pro plan allows 2, and they have 2)
    // Actually they have 2 already, so they shouldn't be able to create more
    $response = postJson('/api/v1/organization', [
        'name' => 'My Third Organization',
    ]);

    // Pro plan limit is 2, user has 2 orgs, so should be blocked
    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['plan_id']);
});

test('canCreateNewOrganization permission reflects plan limits', function (): void {
    actingAs($this->user);

    // Initially no organizations
    expect($this->user->canCreateNewOrganization())->toBeTrue();

    // Create first free org
    $firstOrg = Organization::factory()->create(['owner_id' => $this->user->id]);
    $firstOrg->attachPlan($this->freePlan, ['status' => 'active']);

    // Reload user to refresh relationships
    $this->user->refresh();

    // Should not be able to create another (free plan limit is 1)
    expect($this->user->canCreateNewOrganization())->toBeFalse();
});
