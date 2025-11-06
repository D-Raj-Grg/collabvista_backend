<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\BaseApiController;
use App\Models\Plan;
use App\Models\PlanFeature;
use App\Models\PlanLimit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * @group Admin - Plan Management
 *
 * Admin APIs for managing plans and their features.
 */
class AdminPlanController extends BaseApiController
{
    /**
     * Get all plans.
     *
     * List all plans with their limits and filtering options.
     *
     * @queryParam user_type string Filter by user type (CREATOR, BRAND, GLOBAL). Example: CREATOR
     * @queryParam is_active boolean Filter by active status. Example: true
     * @queryParam per_page int Results per page. Example: 20
     */
    public function index(Request $request): JsonResponse
    {
        $query = Plan::query()->with('limits');

        // Filter by user_type
        if ($request->has('user_type')) {
            $query->where('user_type', strtoupper($request->user_type));
        }

        // Filter by is_active
        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        // Order by priority (higher priority first)
        $query->orderBy('priority', 'desc')->orderBy('price', 'asc');

        $perPage = $request->input('per_page', 50);
        $plans = $query->paginate($perPage);

        return $this->successResponse($plans);
    }

    /**
     * Get plan details.
     *
     * Get detailed information about a specific plan including its limits.
     */
    public function show(string $uuid): JsonResponse
    {
        $plan = Plan::where('uuid', $uuid)
            ->with('limits')
            ->firstOrFail();

        return $this->successResponse($plan);
    }

    /**
     * Create new plan.
     *
     * Create a new plan with optional feature limits.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'slug'          => 'required|string|unique:plans,slug|max:255',
            'user_type'     => ['required', Rule::in(['CREATOR', 'BRAND', 'GLOBAL'])],
            'description'   => 'nullable|string',
            'price'         => 'required|numeric|min:0',
            'currency'      => 'required|string|size:3',
            'market'        => 'nullable|string|size:2',
            'billing_cycle' => ['required', Rule::in(['monthly', 'yearly', 'lifetime'])],
            'priority'      => 'nullable|integer',
            'group'         => 'nullable|string|max:255',
            'is_active'     => 'boolean',
            'limits'        => 'nullable|array',
            'limits.*'      => 'required|string',
        ]);

        try {
            $plan = DB::transaction(function () use ($validated) {
                // Extract limits
                $limits = $validated['limits'] ?? [];
                unset($validated['limits']);

                // Create plan
                $plan = Plan::create(array_merge($validated, [
                    'uuid'      => (string) Str::uuid(),
                    'is_active' => $validated['is_active'] ?? true,
                    'priority'  => $validated['priority'] ?? 1000,
                ]));

                // Create plan limits
                foreach ($limits as $feature => $value) {
                    $featureConfig = PlanFeature::where('feature', $feature)->first();

                    if (!$featureConfig) {
                        continue; // Skip if feature doesn't exist
                    }

                    PlanLimit::create([
                        'plan_id'        => $plan->id,
                        'feature'        => $feature,
                        'value'          => $value,
                        'type'           => $featureConfig->type,
                        'tracking_scope' => $featureConfig->tracking_scope,
                    ]);
                }

                return $plan->load('limits');
            });

            return $this->successResponse($plan, 'Plan created successfully', 201);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to create plan: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Update plan.
     *
     * Update plan metadata. Use AdminPlanLimitController to update limits.
     */
    public function update(Request $request, string $uuid): JsonResponse
    {
        $plan = Plan::where('uuid', $uuid)->firstOrFail();

        $validated = $request->validate([
            'name'          => 'sometimes|required|string|max:255',
            'user_type'     => ['sometimes', 'required', Rule::in(['CREATOR', 'BRAND', 'GLOBAL'])],
            'description'   => 'nullable|string',
            'price'         => 'sometimes|required|numeric|min:0',
            'currency'      => 'sometimes|required|string|size:3',
            'market'        => 'nullable|string|size:2',
            'billing_cycle' => ['sometimes', 'required', Rule::in(['monthly', 'yearly', 'lifetime'])],
            'priority'      => 'nullable|integer',
            'group'         => 'nullable|string|max:255',
            'is_active'     => 'boolean',
        ]);

        $plan->update($validated);

        return $this->successResponse($plan->load('limits'), 'Plan updated successfully');
    }

    /**
     * Delete plan.
     *
     * Soft delete a plan. Cannot delete if there are active subscriptions.
     */
    public function destroy(string $uuid): JsonResponse
    {
        $plan = Plan::where('uuid', $uuid)->firstOrFail();

        // Check for active subscriptions
        $hasActiveSubscriptions = DB::table('organization_plans')
            ->where('plan_id', $plan->id)
            ->where('is_revoked', false)
            ->where('status', 'active')
            ->exists();

        if ($hasActiveSubscriptions) {
            return $this->errorResponse(
                'Cannot delete plan with active subscriptions. Please cancel or reassign subscriptions first.',
                400
            );
        }

        // Delete plan limits first
        DB::table('plan_limits')->where('plan_id', $plan->id)->delete();

        // Delete the plan
        $plan->delete();

        return $this->successResponse(null, 'Plan deleted successfully');
    }

    /**
     * Activate plan.
     *
     * Make a plan available for purchase.
     */
    public function activate(string $uuid): JsonResponse
    {
        $plan = Plan::where('uuid', $uuid)->firstOrFail();

        $plan->update(['is_active' => true]);

        return $this->successResponse($plan, 'Plan activated successfully');
    }

    /**
     * Deactivate plan.
     *
     * Hide a plan from the pricing page (existing subscriptions unaffected).
     */
    public function deactivate(string $uuid): JsonResponse
    {
        $plan = Plan::where('uuid', $uuid)->firstOrFail();

        $plan->update(['is_active' => false]);

        return $this->successResponse($plan, 'Plan deactivated successfully');
    }

    /**
     * Duplicate plan.
     *
     * Create a copy of an existing plan with a new slug.
     */
    public function duplicate(Request $request, string $uuid): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|unique:plans,slug|max:255',
        ]);

        $sourcePlan = Plan::where('uuid', $uuid)->with('limits')->firstOrFail();

        try {
            $newPlan = DB::transaction(function () use ($sourcePlan, $validated) {
                // Create new plan (copy all attributes)
                $newPlan = Plan::create([
                    'uuid'          => (string) Str::uuid(),
                    'name'          => $validated['name'],
                    'slug'          => $validated['slug'],
                    'user_type'     => $sourcePlan->user_type,
                    'description'   => $sourcePlan->description,
                    'price'         => $sourcePlan->price,
                    'currency'      => $sourcePlan->currency,
                    'market'        => $sourcePlan->market,
                    'billing_cycle' => $sourcePlan->billing_cycle,
                    'priority'      => $sourcePlan->priority - 1, // Lower priority than source
                    'group'         => $sourcePlan->group,
                    'is_active'     => false, // Start as inactive
                ]);

                // Copy all limits
                foreach ($sourcePlan->limits as $limit) {
                    PlanLimit::create([
                        'plan_id'        => $newPlan->id,
                        'feature'        => $limit->feature,
                        'value'          => $limit->value,
                        'type'           => $limit->type,
                        'tracking_scope' => $limit->tracking_scope,
                    ]);
                }

                return $newPlan->load('limits');
            });

            return $this->successResponse($newPlan, 'Plan duplicated successfully', 201);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to duplicate plan: ' . $e->getMessage(), 500);
        }
    }
}
