<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\BaseApiController;
use App\Models\Collaboration;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Admin - Platform Metrics
 *
 * Admin APIs for platform analytics and metrics.
 */
class AdminMetricsController extends BaseApiController
{
    /**
     * Get dashboard metrics.
     */
    public function dashboard(Request $request): JsonResponse
    {
        $metrics = [
            'total_users'              => User::count(),
            'total_creators'           => User::where('user_type', 'CREATOR')->count(),
            'total_brands'             => User::where('user_type', 'BRAND')->count(),
            'total_collaborations'     => Collaboration::count(),
            'active_collaborations'    => Collaboration::whereIn('status', ['ACCEPTED', 'IN_PROGRESS', 'DELIVERED'])->count(),
            'completed_collaborations' => Collaboration::where('status', 'COMPLETED')->count(),
            'total_revenue'            => Payment::where('status', 'completed')->sum('commission_amount'),
            'pending_payouts'          => \App\Models\PayoutRequest::where('status', 'PENDING')->count(),
        ];

        return $this->successResponse($metrics);
    }

    /**
     * Get user metrics.
     */
    public function users(Request $request): JsonResponse
    {
        $metrics = [
            'new_users_today'      => User::whereDate('created_at', today())->count(),
            'new_users_this_week'  => User::whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
            'new_users_this_month' => User::whereMonth('created_at', now()->month)->count(),
            'verified_users'       => User::whereNotNull('email_verified_at')->count(),
        ];

        return $this->successResponse($metrics);
    }

    /**
     * Get revenue metrics.
     */
    public function revenue(Request $request): JsonResponse
    {
        $metrics = [
            'today_revenue'      => Payment::where('status', 'completed')->whereDate('paid_at', today())->sum('commission_amount'),
            'this_week_revenue'  => Payment::where('status', 'completed')->whereBetween('paid_at', [now()->startOfWeek(), now()->endOfWeek()])->sum('commission_amount'),
            'this_month_revenue' => Payment::where('status', 'completed')->whereMonth('paid_at', now()->month)->sum('commission_amount'),
            'total_revenue'      => Payment::where('status', 'completed')->sum('commission_amount'),
        ];

        return $this->successResponse($metrics);
    }

    /**
     * Get collaboration metrics.
     */
    public function collaborations(Request $request): JsonResponse
    {
        $metrics = [
            'total'     => Collaboration::count(),
            'pending'   => Collaboration::where('status', 'PENDING')->count(),
            'active'    => Collaboration::whereIn('status', ['ACCEPTED', 'IN_PROGRESS', 'DELIVERED'])->count(),
            'completed' => Collaboration::where('status', 'COMPLETED')->count(),
            'cancelled' => Collaboration::where('status', 'CANCELLED')->count(),
            'disputed'  => Collaboration::where('status', 'DISPUTED')->count(),
        ];

        return $this->successResponse($metrics);
    }

    /**
     * Get platform health metrics.
     */
    public function platformHealth(Request $request): JsonResponse
    {
        $metrics = [
            'pending_payouts'         => \App\Models\PayoutRequest::where('status', 'PENDING')->count(),
            'failed_payments'         => Payment::where('status', 'failed')->count(),
            'disputed_collaborations' => Collaboration::where('status', 'DISPUTED')->count(),
        ];

        return $this->successResponse($metrics);
    }
}
