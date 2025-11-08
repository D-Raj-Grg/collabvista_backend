<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseApiController;
use App\Models\Campaign;
use App\Services\CampaignStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Campaigns
 *
 * APIs for managing brand campaigns (brand-only).
 */
class CampaignController extends BaseApiController
{
    /**
     * List own campaigns.
     *
     * Get all campaigns for the authenticated brand.
     *
     * @queryParam status string optional Filter by status (DRAFT/RUNNING/PAUSED/COMPLETED/CANCELLED)
     * @queryParam category string optional Filter by category
     *
     * @response 200 {
     *   "success": true,
     *   "message": "",
     *   "data": [
     *     {
     *       "uuid": "550e8400-e29b-41d4-a716-446655440000",
     *       "title": "Summer Fashion Campaign",
     *       "description": "Looking for fashion creators for summer collection",
     *       "category": "fashion",
     *       "budget_min": "10000.00",
     *       "budget_max": "50000.00",
     *       "deadline": "2025-12-31",
     *       "status": "RUNNING",
     *       "created_at": "2025-10-19T10:00:00.000000Z"
     *     }
     *   ]
     * }
     */
    public function index(Request $request): JsonResponse
    {
        // Ensure user is brand
        if (auth()->user()->user_type !== 'BRAND') {
            return $this->forbiddenResponse('Only brands can manage campaigns');
        }

        // Ensure workspace context
        if ($error = $this->requireWorkspaceContext()) {
            return $error;
        }

        $workspace = $this->getCurrentWorkspace();
        $organization = $this->getCurrentOrganization();

        // Build query
        $query = Campaign::where('brand_id', $organization->id)
            ->where('workspace_id', $workspace->id);

        // Apply filters
        if ($request->filled('status')) {
            $query->withStatus($request->status);
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        $campaigns = $query->orderBy('created_at', 'desc')->get();

        return $this->successResponse($campaigns);
    }

    /**
     * Create new campaign.
     *
     * Create a new campaign. Only brands can create campaigns.
     *
     * @bodyParam title string required Campaign title. Example: Summer Fashion Campaign
     * @bodyParam description string required Detailed description. Example: We are looking for fashion creators to promote our summer collection
     * @bodyParam category string optional Category. Example: fashion
     * @bodyParam brief_document string optional URL to uploaded brief document. Example: https://example.com/brief.pdf
     * @bodyParam budget_min number optional Minimum budget in NPR. Example: 10000
     * @bodyParam budget_max number optional Maximum budget in NPR. Example: 50000
     * @bodyParam deadline date optional Campaign deadline (YYYY-MM-DD). Example: 2025-12-31
     * @bodyParam target_creators object optional Target creator criteria. Example: {"categories": ["fashion", "lifestyle"], "platforms": ["INSTAGRAM"]}
     * @bodyParam status string optional Status (DRAFT/RUNNING). Example: RUNNING
     *
     * @response 201 {
     *   "success": true,
     *   "message": "Campaign created successfully",
     *   "data": {
     *     "uuid": "550e8400-e29b-41d4-a716-446655440000",
     *     "title": "Summer Fashion Campaign",
     *     "description": "We are looking for fashion creators",
     *     "category": "fashion",
     *     "budget_min": "10000.00",
     *     "budget_max": "50000.00",
     *     "deadline": "2025-12-31",
     *     "status": "RUNNING"
     *   }
     * }
     */
    public function store(Request $request): JsonResponse
    {
        // Ensure user is brand
        if (auth()->user()->user_type !== 'BRAND') {
            return $this->forbiddenResponse('Only brands can create campaigns');
        }

        // Ensure workspace context
        if ($error = $this->requireWorkspaceContext()) {
            return $error;
        }

        $workspace = $this->getCurrentWorkspace();
        $organization = $this->getCurrentOrganization();

        // Validate request
        $validated = $request->validate([
            'title'           => 'required|string|max:255',
            'description'     => 'required|string|max:5000',
            'category'        => 'nullable|string|max:100',
            'brief_document'  => 'nullable|string|url|max:500',
            'budget_min'      => 'nullable|numeric|min:0',
            'budget_max'      => 'nullable|numeric|min:0|gte:budget_min',
            'deadline'        => 'nullable|date|after:today',
            'target_creators' => 'nullable|array',
            'status'          => 'nullable|string|in:DRAFT,RUNNING,PAUSED',
        ]);

        // Create campaign
        $campaign = Campaign::create([
            'brand_id'        => $organization->id,
            'workspace_id'    => $workspace->id,
            'title'           => $validated['title'],
            'description'     => $validated['description'],
            'category'        => $validated['category'] ?? null,
            'brief_document'  => $validated['brief_document'] ?? null,
            'budget_min'      => $validated['budget_min'] ?? null,
            'budget_max'      => $validated['budget_max'] ?? null,
            'deadline'        => $validated['deadline'] ?? null,
            'target_creators' => $validated['target_creators'] ?? null,
            'status'          => $validated['status'] ?? 'RUNNING',
        ]);

        return $this->createdResponse($campaign, 'Campaign created successfully');
    }

    /**
     * Get single campaign.
     *
     * Retrieve details of a specific campaign.
     *
     * @urlParam uuid string required Campaign UUID. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @response 200 {
     *   "success": true,
     *   "message": "",
     *   "data": {
     *     "uuid": "550e8400-e29b-41d4-a716-446655440000",
     *     "title": "Summer Fashion Campaign",
     *     "description": "We are looking for fashion creators",
     *     "category": "fashion",
     *     "budget_min": "10000.00",
     *     "budget_max": "50000.00",
     *     "deadline": "2025-12-31",
     *     "status": "RUNNING",
     *     "active_collaborations_count": 2,
     *     "is_editable": true,
     *     "editable_fields": ["title", "description", "category", "brief_document", "target_creators"],
     *     "available_transitions": ["PAUSED", "CANCELLED"]
     *   }
     * }
     */
    public function show(string $uuid): JsonResponse
    {
        $campaign = Campaign::where('uuid', $uuid)->first();

        if (!$campaign) {
            return $this->notFoundResponse('Campaign not found');
        }

        $organization = $this->getCurrentOrganization();

        // Only brand can view their own campaign
        if ($campaign->brand_id !== $organization->id) {
            return $this->forbiddenResponse('You do not have permission to view this campaign');
        }

        // Add metadata for frontend
        $campaignData = $campaign->toArray();
        $campaignData['active_collaborations_count'] = $campaign->getActiveCollaborationsCount();
        $campaignData['is_editable'] = $campaign->isEditable();
        $campaignData['editable_fields'] = $campaign->getEditableFields();
        $campaignData['available_transitions'] = CampaignStatusService::getAvailableTransitions($campaign);

        return $this->successResponse($campaignData);
    }

    /**
     * Update campaign.
     *
     * Update an existing campaign. Only the brand who owns the campaign can update it.
     *
     * @urlParam uuid string required Campaign UUID. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @bodyParam title string optional Campaign title. Example: Updated Campaign Title
     * @bodyParam description string optional Detailed description
     * @bodyParam category string optional Category. Example: fashion
     * @bodyParam brief_document string optional URL to brief document
     * @bodyParam budget_min number optional Minimum budget in NPR. Example: 15000
     * @bodyParam budget_max number optional Maximum budget in NPR. Example: 60000
     * @bodyParam deadline date optional Campaign deadline. Example: 2025-12-31
     * @bodyParam target_creators object optional Target creator criteria
     * @bodyParam status string optional Status. Example: RUNNING
     *
     * @response 200 {
     *   "success": true,
     *   "message": "Campaign updated successfully",
     *   "data": {
     *     "uuid": "550e8400-e29b-41d4-a716-446655440000",
     *     "title": "Updated Campaign Title"
     *   }
     * }
     */
    public function update(Request $request, string $uuid): JsonResponse
    {
        $campaign = Campaign::where('uuid', $uuid)->first();

        if (!$campaign) {
            return $this->notFoundResponse('Campaign not found');
        }

        $organization = $this->getCurrentOrganization();

        // Only brand can update their own campaign
        if ($campaign->brand_id !== $organization->id) {
            return $this->forbiddenResponse('You do not have permission to update this campaign');
        }

        // Check if campaign is editable (terminal states cannot be edited)
        if (!$campaign->isEditable()) {
            return $this->errorResponse(
                'This campaign cannot be edited. Completed and cancelled campaigns are locked.',
                422,
                'CAMPAIGN_NOT_EDITABLE'
            );
        }

        // Validate request
        $validated = $request->validate([
            'title'           => 'sometimes|required|string|max:255',
            'description'     => 'sometimes|required|string|max:5000',
            'category'        => 'nullable|string|max:100',
            'brief_document'  => 'nullable|string|url|max:500',
            'budget_min'      => 'nullable|numeric|min:0',
            'budget_max'      => 'nullable|numeric|min:0|gte:budget_min',
            'deadline'        => 'nullable|date|after:today',
            'target_creators' => 'nullable|array',
            'status'          => 'nullable|string|in:DRAFT,RUNNING,PAUSED,COMPLETED,CANCELLED',
        ]);

        // Get editable fields for this campaign
        $editableFields = $campaign->getEditableFields();

        // Check if any locked fields are being updated
        $lockedFields = array_diff(array_keys($validated), $editableFields);

        if (!empty($lockedFields)) {
            $lockedFieldsList = implode(', ', $lockedFields);

            // Special message for budget/deadline fields
            if (array_intersect($lockedFields, ['budget_min', 'budget_max', 'deadline'])) {
                return $this->errorResponse(
                    "Cannot edit budget or deadline fields. This campaign has {$campaign->getActiveCollaborationsCount()} active collaboration(s) with agreed terms.",
                    422,
                    'FIELD_LOCKED'
                );
            }

            return $this->errorResponse(
                "The following fields cannot be edited: {$lockedFieldsList}",
                422,
                'FIELD_LOCKED'
            );
        }

        // If status is being updated, validate the transition
        if (isset($validated['status']) && $validated['status'] !== $campaign->status) {
            $validation = CampaignStatusService::validateTransition($campaign, $validated['status']);

            if (!$validation['success']) {
                return $this->errorResponse(
                    $validation['error'],
                    422,
                    $validation['code'] ?? 'VALIDATION_ERROR'
                );
            }
        }

        $campaign->update($validated);

        return $this->successResponse($campaign, 'Campaign updated successfully');
    }

    /**
     * Delete campaign.
     *
     * Soft delete a campaign. Only the brand who owns the campaign can delete it.
     *
     * @urlParam uuid string required Campaign UUID. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @response 200 {
     *   "success": true,
     *   "message": "Campaign deleted successfully",
     *   "data": null
     * }
     */
    public function destroy(string $uuid): JsonResponse
    {
        $campaign = Campaign::where('uuid', $uuid)->first();

        if (!$campaign) {
            return $this->notFoundResponse('Campaign not found');
        }

        $organization = $this->getCurrentOrganization();

        // Only brand can delete their own campaign
        if ($campaign->brand_id !== $organization->id) {
            return $this->forbiddenResponse('You do not have permission to delete this campaign');
        }

        $campaign->delete();

        return $this->successResponse(null, 'Campaign deleted successfully');
    }

    /**
     * Update campaign status.
     *
     * Update the status of a campaign.
     *
     * @urlParam uuid string required Campaign UUID. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @bodyParam status string required New status (DRAFT/RUNNING/PAUSED/COMPLETED/CANCELLED). Example: RUNNING
     *
     * @response 200 {
     *   "success": true,
     *   "message": "Campaign status updated successfully",
     *   "data": {
     *     "uuid": "550e8400-e29b-41d4-a716-446655440000",
     *     "status": "RUNNING"
     *   }
     * }
     */
    public function updateStatus(Request $request, string $uuid): JsonResponse
    {
        $campaign = Campaign::where('uuid', $uuid)->first();

        if (!$campaign) {
            return $this->notFoundResponse('Campaign not found');
        }

        $organization = $this->getCurrentOrganization();

        // Only brand can update their own campaign status
        if ($campaign->brand_id !== $organization->id) {
            return $this->forbiddenResponse('You do not have permission to update this campaign');
        }

        $validated = $request->validate([
            'status' => 'required|string|in:DRAFT,RUNNING,PAUSED,COMPLETED,CANCELLED',
        ]);

        $newStatus = $validated['status'];

        // Validate status transition using CampaignStatusService
        $validation = CampaignStatusService::validateTransition($campaign, $newStatus);

        if (!$validation['success']) {
            return $this->errorResponse(
                $validation['error'],
                422,
                $validation['code'] ?? 'VALIDATION_ERROR'
            );
        }

        $campaign->update(['status' => $newStatus]);

        return $this->successResponse($campaign, 'Campaign status updated successfully');
    }
}
