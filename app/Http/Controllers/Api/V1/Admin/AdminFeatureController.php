<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\BaseApiController;
use App\Models\PlanFeature;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * @group Admin - Feature Management
 *
 * Admin APIs for managing plan features.
 */
class AdminFeatureController extends BaseApiController
{
    /**
     * Get all features.
     *
     * List all plan features with filtering and sorting.
     *
     * @queryParam category string Filter by category. Example: communication
     * @queryParam type string Filter by type (limit, boolean). Example: limit
     * @queryParam is_active boolean Filter by active status. Example: true
     */
    public function index(Request $request): JsonResponse
    {
        $query = PlanFeature::query();

        // Filter by category
        if ($request->has('category')) {
            $query->where('category', $request->category);
        }

        // Filter by type
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        // Filter by is_active
        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        // Order by display_order and name
        $query->orderBy('display_order', 'asc')->orderBy('name', 'asc');

        $features = $query->get();

        return $this->successResponse($features);
    }

    /**
     * Get feature details.
     *
     * Get detailed information about a specific feature.
     */
    public function show(int $id): JsonResponse
    {
        $feature = PlanFeature::findOrFail($id);

        // Get plans that have this feature
        $plansWithFeature = $feature->limits()
            ->with('plan:id,uuid,name,slug')
            ->get()
            ->pluck('plan')
            ->unique('id');

        $featureData = $feature->toArray();
        $featureData['plans'] = $plansWithFeature;

        return $this->successResponse($featureData);
    }

    /**
     * Create new feature.
     *
     * Create a new plan feature that can be assigned to plans.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'feature'        => 'required|string|unique:plan_features,feature|max:255',
            'name'           => 'required|string|max:255',
            'description'    => 'nullable|string',
            'type'           => ['required', Rule::in(['limit', 'boolean'])],
            'period'         => ['required', Rule::in(['lifetime', 'monthly', 'yearly', 'weekly', 'daily'])],
            'category'       => 'required|string|max:255',
            'tracking_scope' => ['required', Rule::in(['organization', 'workspace'])],
            'display_order'  => 'nullable|integer',
            'is_active'      => 'boolean',
        ]);

        $feature = PlanFeature::create(array_merge($validated, [
            'is_active'     => $validated['is_active'] ?? true,
            'display_order' => $validated['display_order'] ?? 999,
        ]));

        return $this->successResponse($feature, 'Feature created successfully', 201);
    }

    /**
     * Update feature.
     *
     * Update feature metadata. Changing the feature key is not allowed.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $feature = PlanFeature::findOrFail($id);

        $validated = $request->validate([
            'name'           => 'sometimes|required|string|max:255',
            'description'    => 'nullable|string',
            'type'           => ['sometimes', 'required', Rule::in(['limit', 'boolean'])],
            'period'         => ['sometimes', 'required', Rule::in(['lifetime', 'monthly', 'yearly', 'weekly', 'daily'])],
            'category'       => 'sometimes|required|string|max:255',
            'tracking_scope' => ['sometimes', 'required', Rule::in(['organization', 'workspace'])],
            'display_order'  => 'nullable|integer',
            'is_active'      => 'boolean',
        ]);

        $feature->update($validated);

        return $this->successResponse($feature, 'Feature updated successfully');
    }

    /**
     * Delete feature.
     *
     * Soft delete a feature. Cannot delete if assigned to any plans.
     */
    public function destroy(int $id): JsonResponse
    {
        $feature = PlanFeature::findOrFail($id);

        // Check if feature is used in any plan limits
        $isUsedInPlans = $feature->limits()->exists();

        if ($isUsedInPlans) {
            return $this->errorResponse(
                'Cannot delete feature that is assigned to plans. Remove from all plans first.',
                400
            );
        }

        $feature->delete();

        return $this->successResponse(null, 'Feature deleted successfully');
    }

    /**
     * Activate feature.
     *
     * Make a feature available for assignment to plans.
     */
    public function activate(int $id): JsonResponse
    {
        $feature = PlanFeature::findOrFail($id);

        $feature->update(['is_active' => true]);

        return $this->successResponse($feature, 'Feature activated successfully');
    }

    /**
     * Deactivate feature.
     *
     * Hide a feature from admin UI (existing plan assignments unaffected).
     */
    public function deactivate(int $id): JsonResponse
    {
        $feature = PlanFeature::findOrFail($id);

        $feature->update(['is_active' => false]);

        return $this->successResponse($feature, 'Feature deactivated successfully');
    }

    /**
     * Reorder features.
     *
     * Update display_order for multiple features at once.
     */
    public function reorder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'features'                 => 'required|array',
            'features.*.id'            => 'required|integer|exists:plan_features,id',
            'features.*.display_order' => 'required|integer|min:0',
        ]);

        foreach ($validated['features'] as $featureData) {
            PlanFeature::where('id', $featureData['id'])
                ->update(['display_order' => $featureData['display_order']]);
        }

        return $this->successResponse(null, 'Features reordered successfully');
    }
}
