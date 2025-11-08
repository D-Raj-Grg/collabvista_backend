<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\BaseApiController;
use App\Models\AdminAuditLog;
use App\Models\User;
use App\Models\UsernameHistory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Admin - User History Data
 *
 * Admin APIs for viewing user historical data and audit logs.
 */
class AdminUserHistoryController extends BaseApiController
{
    /**
     * Get user username history.
     */
    public function usernameHistory(string $uuid, Request $request): JsonResponse
    {
        $user = User::where('uuid', $uuid)->firstOrFail();

        $perPage = $request->input('per_page', 10);

        $history = UsernameHistory::where('user_id', $user->id)
            ->orderBy('changed_at', 'desc')
            ->paginate($perPage);

        return $this->successResponse($history);
    }

    /**
     * Get admin audit logs for user.
     */
    public function auditLogs(string $uuid, Request $request): JsonResponse
    {
        $user = User::where('uuid', $uuid)->firstOrFail();

        $perPage = $request->input('per_page', 20);

        $logs = AdminAuditLog::where('target_type', User::class)
            ->where('target_id', $user->uuid)
            ->with('admin:id,uuid,name,email')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return $this->successResponse($logs);
    }
}
