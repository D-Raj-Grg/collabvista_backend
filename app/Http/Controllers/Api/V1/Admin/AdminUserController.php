<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\BaseApiController;
use App\Mail\UserSuspendedNotification;
use App\Mail\UserUnsuspendedNotification;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

/**
 * @group Admin - User Management
 *
 * Admin APIs for managing users.
 */
class AdminUserController extends BaseApiController
{
    /**
     * Get all users.
     *
     * List all users with filtering options.
     *
     * @queryParam user_type string Filter by user type (CREATOR, BRAND, ADMIN). Example: CREATOR
     * @queryParam search string Search by name or email. Example: john
     * @queryParam per_page int Results per page. Example: 20
     */
    public function index(Request $request): JsonResponse
    {
        $query = User::query()->with(['accessibleOrganizations']);

        if ($request->has('user_type')) {
            $query->where('user_type', strtoupper($request->user_type));
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search): void {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $perPage = $request->input('per_page', 20);
        $users = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return $this->successResponse($users);
    }

    /**
     * Get user details.
     */
    public function show(string $uuid): JsonResponse
    {
        $user = User::where('uuid', $uuid)
            ->with(['accessibleOrganizations', 'creatorProfile', 'accessibleOrganizations.brandProfile'])
            ->firstOrFail();

        return $this->successResponse($user);
    }

    /**
     * Suspend user.
     */
    public function suspend(string $uuid, Request $request): JsonResponse
    {
        $request->validate([
            'reason' => 'required|string|min:10',
        ]);

        $user = User::where('uuid', $uuid)->firstOrFail();

        $user->update([
            'is_suspended'     => true,
            'suspended_at'     => now(),
            'suspended_reason' => $request->reason,
        ]);

        // Send suspension notification email to user
        Mail::to($user->email)->queue(new UserSuspendedNotification($user, $request->reason));

        return $this->successResponse($user, 'User suspended successfully');
    }

    /**
     * Unsuspend user.
     */
    public function unsuspend(string $uuid): JsonResponse
    {
        $user = User::where('uuid', $uuid)->firstOrFail();

        $user->update([
            'is_suspended'     => false,
            'suspended_at'     => null,
            'suspended_reason' => null,
        ]);

        // Send unsuspension notification email to user
        Mail::to($user->email)->queue(new UserUnsuspendedNotification($user));

        return $this->successResponse($user, 'User unsuspended successfully');
    }

    /**
     * Verify user.
     */
    public function verify(string $uuid): JsonResponse
    {
        $user = User::where('uuid', $uuid)->firstOrFail();

        if (!$user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return $this->successResponse(null, 'User verified successfully');
    }

    /**
     * Delete user.
     */
    public function destroy(string $uuid): JsonResponse
    {
        $user = User::where('uuid', $uuid)->firstOrFail();

        if ($user->user_type === 'ADMIN') {
            return $this->errorResponse('Cannot delete admin users', 400);
        }

        $user->delete();

        return $this->successResponse(null, 'User deleted successfully');
    }
}
