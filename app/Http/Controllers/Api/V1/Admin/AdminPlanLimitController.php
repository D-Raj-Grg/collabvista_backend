<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\BaseApiController;
use App\Models\Plan;
use App\Models\PlanFeature;
use App\Models\PlanLimit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Admin - Plan Limit Management
 *
 * Admin APIs for managing plan feature limits.
 */
class AdminPlanLimitController extends BaseApiController
{
    /**
     * Get all limits for a plan.
     *
     * List all feature limits configured for a specific plan.
     */
    public function index(string $planUuid): JsonResponse
    {
        $plan = Plan::where('uuid', $planUuid)->firstOrFail();

        $limits = PlanLimit::where('plan_id', $plan->id)
            ->get()
            ->keyBy('feature');

        return $this->successResponse([
            'plan'   => $plan,
            'limits' => $limits,
        ]);
    }

    /**
     * Bulk update plan limits.
     *
     * Update all limits for a plan at once. This is the recommended way to update limits.
     *
     * @bodyParam limits object required Key-value pairs of feature => value. Example: {"team_members": "10", "workspaces": "5"}
     */
    public function bulkUpdate(Request $request, string $planUuid): JsonResponse
    {
        $plan = Plan::where('uuid', $planUuid)->firstOrFail();

        $validated = $request->validate([
            'limits'   => 'required|array',
            'limits.*' => 'required|string',
        ]);

        $updatedLimits = [];

        foreach ($validated['limits'] as $feature => $value) {
            // Get feature configuration
            $featureConfig = PlanFeature::where('feature', $feature)->first();

            if (!$featureConfig) {
                continue; // Skip invalid features
            }

            // Validate value based on type
            if ($featureConfig->type === 'limit') {
                // For limit type: must be numeric or "-1" (unlimited)
                if (!is_numeric($value) && $value !== '-1') {
                    continue;
                }
            } elseif ($featureConfig->type === 'boolean') {
                // For boolean type: must be "true" or "false"
                if (!in_array($value, ['true', 'false'], true)) {
                    continue;
                }
            }

            // Update or create limit
            $limit = PlanLimit::updateOrCreate(
                [
                    'plan_id' => $plan->id,
                    'feature' => $feature,
                ],
                [
                    'value'          => $value,
                    'type'           => $featureConfig->type,
                    'tracking_scope' => $featureConfig->tracking_scope,
                ]
            );

            $updatedLimits[$feature] = $limit;
        }

        return $this->successResponse([
            'plan'   => $plan,
            'limits' => $updatedLimits,
        ], 'Plan limits updated successfully');
    }

    /**
     * Add or update single limit.
     *
     * Add or update a single feature limit for a plan.
     */
    public function store(Request $request, string $planUuid): JsonResponse
    {
        $plan = Plan::where('uuid', $planUuid)->firstOrFail();

        $validated = $request->validate([
            'feature' => 'required|string|exists:plan_features,feature',
            'value'   => 'required|string',
        ]);

        // Get feature configuration
        $featureConfig = PlanFeature::where('feature', $validated['feature'])->firstOrFail();

        // Validate value based on type
        if ($featureConfig->type === 'limit') {
            if (!is_numeric($validated['value']) && $validated['value'] !== '-1') {
                return $this->errorResponse(
                    'For limit-type features, value must be numeric or "-1" (unlimited)',
                    400
                );
            }
        } elseif ($featureConfig->type === 'boolean') {
            if (!in_array($validated['value'], ['true', 'false'], true)) {
                return $this->errorResponse(
                    'For boolean-type features, value must be "true" or "false"',
                    400
                );
            }
        }

        // Create or update limit
        $limit = PlanLimit::updateOrCreate(
            [
                'plan_id' => $plan->id,
                'feature' => $validated['feature'],
            ],
            [
                'value'          => $validated['value'],
                'type'           => $featureConfig->type,
                'tracking_scope' => $featureConfig->tracking_scope,
            ]
        );

        return $this->successResponse($limit, 'Plan limit updated successfully');
    }

    /**
     * Remove limit from plan.
     *
     * Remove a specific feature limit from a plan.
     */
    public function destroy(string $planUuid, string $feature): JsonResponse
    {
        $plan = Plan::where('uuid', $planUuid)->firstOrFail();

        $deleted = PlanLimit::where('plan_id', $plan->id)
            ->where('feature', $feature)
            ->delete();

        if (!$deleted) {
            return $this->errorResponse('Limit not found', 404);
        }

        return $this->successResponse(null, 'Plan limit removed successfully');
    }

    /**
     * Copy limits from another plan.
     *
     * Copy all feature limits from one plan to another.
     */
    public function copy(Request $request, string $planUuid): JsonResponse
    {
        $plan = Plan::where('uuid', $planUuid)->firstOrFail();

        $validated = $request->validate([
            'source_plan_uuid' => 'required|string|exists:plans,uuid',
            'overwrite'        => 'boolean',
        ]);

        $sourcePlan = Plan::where('uuid', $validated['source_plan_uuid'])->firstOrFail();

        $overwrite = $validated['overwrite'] ?? false;
        $copiedCount = 0;

        foreach ($sourcePlan->limits as $sourceLimit) {
            // Check if limit already exists
            $exists = PlanLimit::where('plan_id', $plan->id)
                ->where('feature', $sourceLimit->feature)
                ->exists();

            if ($exists && !$overwrite) {
                continue; // Skip if exists and overwrite is false
            }

            // Copy limit
            PlanLimit::updateOrCreate(
                [
                    'plan_id' => $plan->id,
                    'feature' => $sourceLimit->feature,
                ],
                [
                    'value'          => $sourceLimit->value,
                    'type'           => $sourceLimit->type,
                    'tracking_scope' => $sourceLimit->tracking_scope,
                ]
            );

            $copiedCount++;
        }

        return $this->successResponse([
            'plan'         => $plan->load('limits'),
            'copied_count' => $copiedCount,
        ], "Copied {$copiedCount} limits from {$sourcePlan->name}");
    }

    /**
     * Get comparison of limits across plans.
     *
     * Compare feature limits across all plans or filtered by user_type.
     *
     * @queryParam user_type string Filter plans by user type. Example: CREATOR
     */
    public function compare(Request $request): JsonResponse
    {
        $query = Plan::query()->with('limits')->where('is_active', true);

        if ($request->has('user_type')) {
            $query->userType(strtoupper($request->user_type));
        }

        $plans = $query->orderBy('priority', 'desc')->get();

        // Get all features
        $features = PlanFeature::where('is_active', true)
            ->orderBy('display_order', 'asc')
            ->get();

        // Build comparison matrix
        $comparison = [];

        foreach ($features as $feature) {
            $featureComparison = [
                'feature'  => $feature->feature,
                'name'     => $feature->name,
                'type'     => $feature->type,
                'category' => $feature->category,
                'plans'    => [],
            ];

            foreach ($plans as $plan) {
                $limit = $plan->limits->firstWhere('feature', $feature->feature);
                $featureComparison['plans'][$plan->slug] = $limit ? $limit->value : null;
            }

            $comparison[] = $featureComparison;
        }

        return $this->successResponse([
            'plans' => $plans->map(fn ($p) => [
                'uuid'      => $p->uuid,
                'name'      => $p->name,
                'slug'      => $p->slug,
                'user_type' => $p->user_type,
                'price'     => $p->price,
            ]),
            'comparison' => $comparison,
        ]);
    }
}
