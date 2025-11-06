<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\BaseApiController;
use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Admin - Audit Logs
 *
 * Admin APIs for viewing audit logs and admin activity tracking.
 */
class AdminAuditController extends BaseApiController
{
    /**
     * List all audit logs.
     */
    public function index(Request $request): JsonResponse
    {
        $query = AdminAuditLog::with(['admin']);

        // Filter by admin
        if ($request->has('admin_id')) {
            $admin = User::where('uuid', $request->admin_id)->firstOrFail();
            $query->byAdmin($admin->id);
        }

        // Filter by action
        if ($request->has('action')) {
            $query->byAction($request->action);
        }

        // Filter by target type
        if ($request->has('target_type')) {
            $query->byTargetType($request->target_type);
        }

        // Filter by date range
        if ($request->has('date_from') && $request->has('date_to')) {
            $query->dateRange($request->date_from, $request->date_to);
        } elseif ($request->has('date_from')) {
            $query->where('created_at', '>=', $request->date_from);
        } elseif ($request->has('date_to')) {
            $query->where('created_at', '<=', $request->date_to);
        }

        $perPage = $request->input('per_page', 20);
        $logs = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return $this->successResponse($logs);
    }

    /**
     * Get audit log details.
     */
    public function show(string $uuid): JsonResponse
    {
        $log = AdminAuditLog::where('uuid', $uuid)
            ->with(['admin'])
            ->firstOrFail();

        return $this->successResponse($log);
    }

    /**
     * Get user-specific admin actions (all admin actions performed on a user).
     */
    public function userActions(string $uuid, Request $request): JsonResponse
    {
        $user = User::where('uuid', $uuid)->firstOrFail();

        $query = AdminAuditLog::with(['admin'])
            ->where('target_type', 'User')
            ->where('target_id', $user->uuid);

        $perPage = $request->input('per_page', 20);
        $logs = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return $this->successResponse($logs);
    }
}
