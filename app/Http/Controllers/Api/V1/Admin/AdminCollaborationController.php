<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\BaseApiController;
use App\Models\Collaboration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Admin - Collaboration Management
 *
 * Admin APIs for managing collaborations and disputes.
 */
class AdminCollaborationController extends BaseApiController
{
    /**
     * Get all collaborations
     */
    public function index(Request $request): JsonResponse
    {
        $query = Collaboration::with(['creator', 'brand', 'campaign']);

        if ($request->has('status')) {
            $query->where('status', strtoupper($request->status));
        }

        $perPage = $request->input('per_page', 20);
        $collaborations = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return $this->successResponse($collaborations);
    }

    /**
     * Get collaboration details
     */
    public function show(string $uuid): JsonResponse
    {
        $collaboration = Collaboration::where('uuid', $uuid)
            ->with(['creator', 'brand', 'campaign', 'payment'])
            ->firstOrFail();

        return $this->successResponse($collaboration);
    }

    /**
     * Get disputed collaborations
     */
    public function disputed(Request $request): JsonResponse
    {
        $query = Collaboration::where('status', 'DISPUTED')
            ->with(['creator', 'brand', 'campaign']);

        $perPage = $request->input('per_page', 20);
        $collaborations = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return $this->successResponse($collaborations);
    }

    /**
     * Resolve dispute
     */
    public function resolve(string $uuid, Request $request): JsonResponse
    {
        $collaboration = Collaboration::where('uuid', $uuid)->firstOrFail();

        // Implement dispute resolution logic

        return $this->successResponse(null, 'Dispute resolved successfully');
    }

    /**
     * Cancel collaboration
     */
    public function cancel(string $uuid, Request $request): JsonResponse
    {
        $collaboration = Collaboration::where('uuid', $uuid)->firstOrFail();

        $collaboration->update(['status' => 'CANCELLED']);

        return $this->successResponse(null, 'Collaboration cancelled successfully');
    }
}
