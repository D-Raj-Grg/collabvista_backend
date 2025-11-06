<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\PlanFeature;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * @group Plans
 *
 * APIs for retrieving available subscription plans. Plans include pricing, features, and limits.
 * Plans are grouped by billing cycle (monthly/yearly) and support multiple currencies.
 */
class PlanController extends Controller
{
    /**
     * List all plans.
     *
     * Returns all active subscription plans with their features and limits.
     * Plans are grouped by plan group (e.g., "pro-monthly", "pro-yearly").
     *
     * @unauthenticated
     *
     * @queryParam user_type string Filter plans by user type (CREATOR, BRAND). Example: CREATOR
     *
     * @response 200 {
     *   "success": true,
     *   "data": {
     *     "plans": {
     *       "pro-monthly": {
     *         "uuid": "uuid-here",
     *         "group": "pro",
     *         "name": "Pro",
     *         "slug": "pro-monthly",
     *         "user_type": "CREATOR",
     *         "description": "For growing teams",
     *         "price": 29.99,
     *         "currency": "USD",
     *         "billing_cycle": "monthly",
     *         "is_free": false
     *       }
     *     },
     *     "features": [],
     *     "limits": {}
     *   }
     * }
     */
    public function index(Request $request): JsonResponse
    {
        try {
            // Build query for plans
            $query = Plan::active()->with('limits');

            // Filter by user_type if provided
            if ($request->has('user_type')) {
                $userType = strtoupper($request->user_type);
                $query->userType($userType);
            }

            // Get all active plans with their limits
            $plans = $query->orderBy('priority', 'desc')->get();

            // Get all active features
            $allFeatures = PlanFeature::active()
                ->orderBy('category')
                ->orderBy('display_order')
                ->get();

            // Check if we have user-type-specific plans (CREATOR, BRAND) in the results
            $hasUserTypePlans = $plans->whereNotIn('user_type', ['GLOBAL', null])->isNotEmpty();

            // For user-type-specific requests OR when user-type-specific plans exist,
            // return all plans without grouping
            // Grouping was only needed for the old system with monthly/yearly variants
            if ($request->has('user_type') || $hasUserTypePlans) {
                $plansToReturn = $plans;
            } else {
                // For backward compatibility: Group plans by their group column and get representative plan for each group
                $plansToReturn = $plans->groupBy('group')->map(function ($groupPlans) {
                    // Get the plan with highest priority (first one after ordering by priority desc)
                    return $groupPlans->first();
                })->filter()->values(); // Filter out any nulls
            }

            // Build plans object keyed by slug
            $plansData = [];
            foreach ($plansToReturn as $plan) {
                $plansData[$plan->slug] = [
                    'uuid'          => $plan->uuid,
                    'group'         => $plan->group,
                    'name'          => $plan->name,
                    'slug'          => $plan->slug,
                    'user_type'     => $plan->user_type ?? 'GLOBAL',
                    'description'   => $plan->description,
                    'price'         => (float) $plan->price,
                    'currency'      => $plan->currency,
                    'market'        => $plan->market,
                    'prices'        => $plan->prices ?? null,
                    'max_price'     => (float) $plan->max_price,
                    'billing_cycle' => $plan->billing_cycle,
                    'priority'      => $plan->priority,
                    'is_free'       => $plan->isFree(),
                ];
            }

            // Build features array (metadata only, no limits)
            $featuresData = $allFeatures->map(function ($feature) {
                return [
                    'feature'     => $feature->feature,
                    'name'        => $feature->name,
                    'description' => $feature->description,
                    'type'        => $feature->type,
                    'category'    => $feature->category,
                    'period'      => $feature->period,
                ];
            })->values();

            // Build limits array keyed by slug (or group for backward compatibility), then by feature
            $limitsData = [];
            foreach ($plansToReturn as $plan) {
                // Use slug as key for user-type-specific plans, group for backward compatibility
                $key = ($request->has('user_type') || $hasUserTypePlans) ? $plan->slug : $plan->group;
                $limitsData[$key] = [];
                /** @var iterable<\App\Models\PlanLimit> $planLimits */
                $planLimits = $plan->relationLoaded('limits') ? $plan->limits : [];
                foreach ($planLimits as $limit) {
                    $limitsData[$key][$limit->feature] = [
                        'value' => $limit->value,
                        'type'  => $limit->type,
                    ];
                }
            }

            return response()->json([
                'success' => true,
                'data'    => [
                    'plans'    => $plansData,
                    'features' => $featuresData,
                    'limits'   => $limitsData,
                ],
            ]);
        } catch (Exception $e) {
            Log::error('Error fetching plans', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Unable to fetch plans. Please try again.',
            ], 500);
        }
    }
}
