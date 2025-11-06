<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseApiController;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Services
 *
 * APIs for managing creator services (creator-only).
 */
class ServiceController extends BaseApiController
{
    /**
     * List own services.
     *
     * Get all services for the authenticated creator.
     *
     * @queryParam workspace_id string optional Filter by workspace UUID
     * @queryParam is_active boolean optional Filter by active status
     * @queryParam platform string optional Filter by platform (TIKTOK/INSTAGRAM/YOUTUBE/FACEBOOK)
     * @queryParam category string optional Filter by category
     *
     * @response 200 {
     *   "success": true,
     *   "message": "",
     *   "data": [
     *     {
     *       "uuid": "550e8400-e29b-41d4-a716-446655440000",
     *       "title": "TikTok Short Video - 30 seconds",
     *       "description": "Professional short-form video for TikTok",
     *       "category": "video",
     *       "platform": "TIKTOK",
     *       "price": "5000.00",
     *       "delivery_time": 3,
     *       "is_active": true,
     *       "created_at": "2025-10-19T10:00:00.000000Z"
     *     }
     *   ]
     * }
     */
    public function index(Request $request): JsonResponse
    {
        // Ensure user is creator
        if (auth()->user()->user_type !== 'CREATOR') {
            return $this->forbiddenResponse('Only creators can manage services');
        }

        // Ensure workspace context
        if ($error = $this->requireWorkspaceContext()) {
            return $error;
        }

        $workspace = $this->getCurrentWorkspace();

        // Build query
        $query = Service::where('creator_id', auth()->id())
            ->where('workspace_id', $workspace->id);

        // Apply filters
        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if ($request->filled('platform')) {
            $query->forPlatform($request->platform);
        }

        if ($request->filled('category')) {
            $query->inCategory($request->category);
        }

        $services = $query->orderBy('created_at', 'desc')->get();

        return $this->successResponse($services);
    }

    /**
     * Create new service.
     *
     * Create a new service offering. Only creators can create services.
     *
     * @bodyParam title string required Service title. Example: TikTok Video - 30 seconds
     * @bodyParam description string required Detailed description. Example: Professional short-form video for TikTok with trending audio
     * @bodyParam category string optional Category. Example: video
     * @bodyParam platform string optional Platform (TIKTOK/INSTAGRAM/YOUTUBE/FACEBOOK). Example: TIKTOK
     * @bodyParam deliverables array optional Array of deliverables. Example: ["1 video file", "2 revisions"]
     * @bodyParam price number required Price in NPR. Example: 5000
     * @bodyParam delivery_time integer required Delivery time in days. Example: 3
     * @bodyParam is_active boolean optional Whether service is active. Example: true
     *
     * @response 201 {
     *   "success": true,
     *   "message": "Service created successfully",
     *   "data": {
     *     "uuid": "550e8400-e29b-41d4-a716-446655440000",
     *     "title": "TikTok Short Video - 30 seconds",
     *     "description": "Professional short-form video for TikTok",
     *     "category": "video",
     *     "platform": "TIKTOK",
     *     "price": "5000.00",
     *     "delivery_time": 3,
     *     "is_active": true
     *   }
     * }
     */
    public function store(Request $request): JsonResponse
    {
        // Ensure user is creator
        if (auth()->user()->user_type !== 'CREATOR') {
            return $this->forbiddenResponse('Only creators can create services');
        }

        // Ensure workspace context
        if ($error = $this->requireWorkspaceContext()) {
            return $error;
        }

        $workspace = $this->getCurrentWorkspace();

        // Validate request
        $validated = $request->validate([
            'title'          => 'required|string|max:255',
            'description'    => 'required|string|max:2000',
            'category'       => 'nullable|string|max:100',
            'platform'       => 'nullable|string|in:TIKTOK,INSTAGRAM,YOUTUBE,FACEBOOK,TWITTER',
            'deliverables'   => 'nullable|array',
            'deliverables.*' => 'string|max:255',
            'price'          => 'required|numeric|min:0',
            'delivery_time'  => 'required|integer|min:1',
            'is_active'      => 'nullable|boolean',
        ]);

        // Create service
        $service = Service::create([
            'creator_id'    => auth()->id(),
            'workspace_id'  => $workspace->id,
            'title'         => $validated['title'],
            'description'   => $validated['description'],
            'category'      => $validated['category'] ?? null,
            'platform'      => $validated['platform'] ?? null,
            'deliverables'  => $validated['deliverables'] ?? null,
            'price'         => $validated['price'],
            'delivery_time' => $validated['delivery_time'],
            'is_active'     => $validated['is_active'] ?? true,
        ]);

        return $this->createdResponse($service, 'Service created successfully');
    }

    /**
     * Get single service.
     *
     * Retrieve details of a specific service.
     *
     * @urlParam uuid string required Service UUID. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @response 200 {
     *   "success": true,
     *   "message": "",
     *   "data": {
     *     "uuid": "550e8400-e29b-41d4-a716-446655440000",
     *     "title": "TikTok Short Video - 30 seconds",
     *     "description": "Professional short-form video for TikTok",
     *     "category": "video",
     *     "platform": "TIKTOK",
     *     "price": "5000.00",
     *     "delivery_time": 3,
     *     "is_active": true
     *   }
     * }
     */
    public function show(string $uuid): JsonResponse
    {
        $service = Service::where('uuid', $uuid)->first();

        if (!$service) {
            return $this->notFoundResponse('Service not found');
        }

        // Only creator can view their own service (for editing)
        if ($service->creator_id !== auth()->id()) {
            return $this->forbiddenResponse('You do not have permission to view this service');
        }

        return $this->successResponse($service);
    }

    /**
     * Update service.
     *
     * Update an existing service. Only the creator who owns the service can update it.
     *
     * @urlParam uuid string required Service UUID. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @bodyParam title string optional Service title. Example: TikTok Video - 60 seconds
     * @bodyParam description string optional Detailed description. Example: Professional video with editing
     * @bodyParam category string optional Category. Example: video
     * @bodyParam platform string optional Platform. Example: TIKTOK
     * @bodyParam deliverables array optional Array of deliverables. Example: ["1 video file", "3 revisions"]
     * @bodyParam price number optional Price in NPR. Example: 7500
     * @bodyParam delivery_time integer optional Delivery time in days. Example: 5
     * @bodyParam is_active boolean optional Whether service is active. Example: false
     *
     * @response 200 {
     *   "success": true,
     *   "message": "Service updated successfully",
     *   "data": {
     *     "uuid": "550e8400-e29b-41d4-a716-446655440000",
     *     "title": "TikTok Video - 60 seconds",
     *     "price": "7500.00"
     *   }
     * }
     */
    public function update(Request $request, string $uuid): JsonResponse
    {
        $service = Service::where('uuid', $uuid)->first();

        if (!$service) {
            return $this->notFoundResponse('Service not found');
        }

        // Only creator can update their own service
        if ($service->creator_id !== auth()->id()) {
            return $this->forbiddenResponse('You do not have permission to update this service');
        }

        // Validate request
        $validated = $request->validate([
            'title'          => 'sometimes|required|string|max:255',
            'description'    => 'sometimes|required|string|max:2000',
            'category'       => 'nullable|string|max:100',
            'platform'       => 'nullable|string|in:TIKTOK,INSTAGRAM,YOUTUBE,FACEBOOK,TWITTER',
            'deliverables'   => 'nullable|array',
            'deliverables.*' => 'string|max:255',
            'price'          => 'sometimes|required|numeric|min:0',
            'delivery_time'  => 'sometimes|required|integer|min:1',
            'is_active'      => 'nullable|boolean',
        ]);

        $service->update($validated);

        return $this->successResponse($service, 'Service updated successfully');
    }

    /**
     * Delete service.
     *
     * Soft delete a service. Only the creator who owns the service can delete it.
     *
     * @urlParam uuid string required Service UUID. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @response 200 {
     *   "success": true,
     *   "message": "Service deleted successfully",
     *   "data": null
     * }
     */
    public function destroy(string $uuid): JsonResponse
    {
        $service = Service::where('uuid', $uuid)->first();

        if (!$service) {
            return $this->notFoundResponse('Service not found');
        }

        // Only creator can delete their own service
        if ($service->creator_id !== auth()->id()) {
            return $this->forbiddenResponse('You do not have permission to delete this service');
        }

        $service->delete();

        return $this->successResponse(null, 'Service deleted successfully');
    }

    /**
     * Toggle service active status.
     *
     * Activate or deactivate a service.
     *
     * @urlParam uuid string required Service UUID. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @response 200 {
     *   "success": true,
     *   "message": "Service status updated successfully",
     *   "data": {
     *     "uuid": "550e8400-e29b-41d4-a716-446655440000",
     *     "is_active": false
     *   }
     * }
     */
    public function toggle(string $uuid): JsonResponse
    {
        $service = Service::where('uuid', $uuid)->first();

        if (!$service) {
            return $this->notFoundResponse('Service not found');
        }

        // Only creator can toggle their own service
        if ($service->creator_id !== auth()->id()) {
            return $this->forbiddenResponse('You do not have permission to update this service');
        }

        $service->update(['is_active' => !$service->is_active]);

        return $this->successResponse($service, 'Service status updated successfully');
    }
}
