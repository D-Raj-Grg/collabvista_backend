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
            'total_revenue'            => (float) Payment::where('status', 'completed')->sum('commission_amount'),
            'pending_payouts'          => \App\Models\PayoutRequest::where('status', 'PENDING')->count(),
            'pending_disputes'         => Collaboration::where('status', 'DISPUTED')->count(),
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
        // Calculate monthly revenue for the last 6 months
        $revenueByMonth = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $revenue = Payment::where('status', 'completed')
                ->whereYear('updated_at', $month->year)
                ->whereMonth('updated_at', $month->month)
                ->sum('commission_amount');

            $revenueByMonth[] = [
                'month'   => $month->format('M Y'),
                'revenue' => (float) $revenue,
            ];
        }

        // Calculate growth rate
        $thisMonth = Payment::where('status', 'completed')
            ->whereMonth('updated_at', now()->month)
            ->whereYear('updated_at', now()->year)
            ->sum('commission_amount');

        $lastMonth = Payment::where('status', 'completed')
            ->whereMonth('updated_at', now()->subMonth()->month)
            ->whereYear('updated_at', now()->subMonth()->year)
            ->sum('commission_amount');

        $revenueGrowthRate = null;
        if ($lastMonth > 0) {
            $revenueGrowthRate = (($thisMonth - $lastMonth) / $lastMonth) * 100;
        }

        $metrics = [
            'total_revenue'           => (float) Payment::where('status', 'completed')->sum('commission_amount'),
            'revenue_this_month'      => (float) $thisMonth,
            'revenue_last_month'      => (float) $lastMonth,
            'revenue_growth_rate'     => $revenueGrowthRate ? round($revenueGrowthRate, 2) : null,
            'platform_fees_collected' => (float) Payment::where('status', 'completed')->sum('commission_amount'),
            'revenue_by_month'        => $revenueByMonth,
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

    /**
     * Get user acquisition funnel data.
     */
    public function userAcquisitionFunnel(Request $request): JsonResponse
    {
        $startDate = $request->input('start_date', now()->subMonths(6));
        $endDate = $request->input('end_date', now());

        $totalSignups = User::whereBetween('created_at', [$startDate, $endDate])->count();
        $emailVerified = User::whereBetween('created_at', [$startDate, $endDate])
            ->whereNotNull('email_verified_at')
            ->count();

        // Profile completed: users who have set their user_type (CREATOR or BRAND)
        $profileCompleted = User::whereBetween('created_at', [$startDate, $endDate])
            ->whereIn('user_type', ['CREATOR', 'BRAND'])
            ->count();

        // Active users: creators who have at least one collaboration
        $activeUsers = User::whereBetween('created_at', [$startDate, $endDate])
            ->whereHas('creatorCollaborations')
            ->distinct()
            ->count();

        $funnel = [
            'total_signups'     => $totalSignups,
            'email_verified'    => $emailVerified,
            'profile_completed' => $profileCompleted,
            'active_users'      => $activeUsers,
            'conversion_rates'  => [
                'signup_to_verified'  => $totalSignups > 0 ? round(($emailVerified / $totalSignups) * 100, 2) : 0,
                'verified_to_profile' => $emailVerified > 0 ? round(($profileCompleted / $emailVerified) * 100, 2) : 0,
                'profile_to_active'   => $profileCompleted > 0 ? round(($activeUsers / $profileCompleted) * 100, 2) : 0,
            ],
        ];

        return $this->successResponse($funnel);
    }

    /**
     * Get collaboration funnel data.
     */
    public function collaborationFunnel(Request $request): JsonResponse
    {
        $startDate = $request->input('start_date', now()->subMonths(6));
        $endDate = $request->input('end_date', now());

        $totalRequests = Collaboration::whereBetween('created_at', [$startDate, $endDate])->count();
        $accepted = Collaboration::whereBetween('created_at', [$startDate, $endDate])
            ->whereIn('status', ['ACCEPTED', 'IN_PROGRESS', 'DELIVERED', 'COMPLETED'])
            ->count();
        $inProgress = Collaboration::whereBetween('created_at', [$startDate, $endDate])
            ->whereIn('status', ['IN_PROGRESS', 'DELIVERED', 'COMPLETED'])
            ->count();
        $delivered = Collaboration::whereBetween('created_at', [$startDate, $endDate])
            ->whereIn('status', ['DELIVERED', 'COMPLETED'])
            ->count();
        $completed = Collaboration::whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'COMPLETED')
            ->count();

        $funnel = [
            'total_requests'   => $totalRequests,
            'accepted'         => $accepted,
            'in_progress'      => $inProgress,
            'delivered'        => $delivered,
            'completed'        => $completed,
            'conversion_rates' => [
                'request_to_accepted'    => $totalRequests > 0 ? round(($accepted / $totalRequests) * 100, 2) : 0,
                'accepted_to_progress'   => $accepted > 0 ? round(($inProgress / $accepted) * 100, 2) : 0,
                'progress_to_delivered'  => $inProgress > 0 ? round(($delivered / $inProgress) * 100, 2) : 0,
                'delivered_to_completed' => $delivered > 0 ? round(($completed / $delivered) * 100, 2) : 0,
            ],
            'success_rate' => $totalRequests > 0 ? round(($completed / $totalRequests) * 100, 2) : 0,
        ];

        return $this->successResponse($funnel);
    }

    /**
     * Get top creators ranking.
     */
    public function topCreators(Request $request): JsonResponse
    {
        $limit = $request->input('limit', 10);
        $startDate = $request->input('start_date', now()->subMonths(6));
        $endDate = $request->input('end_date', now());

        $topCreators = User::select('users.*')
            ->selectRaw('COUNT(DISTINCT collaborations.uuid) as collaborations_count')
            ->selectRaw('COALESCE(SUM(CASE WHEN payments.status = "completed" THEN payments.amount - payments.commission_amount ELSE 0 END), 0) as total_earned')
            ->selectRaw('COALESCE(AVG(CASE WHEN collaborations.creator_rating IS NOT NULL THEN collaborations.creator_rating ELSE NULL END), 0) as avg_rating')
            ->join('collaborations', 'users.id', '=', 'collaborations.creator_id')
            ->leftJoin('payments', 'collaborations.uuid', '=', 'payments.collaboration_uuid')
            ->where('users.user_type', 'CREATOR')
            ->whereBetween('collaborations.created_at', [$startDate, $endDate])
            ->groupBy('users.id', 'users.name', 'users.email', 'users.username', 'users.user_type', 'users.email_verified_at', 'users.created_at', 'users.updated_at', 'users.current_organization_id', 'users.current_workspace_id', 'users.last_username_change_at')
            ->orderByDesc('total_earned')
            ->limit($limit)
            ->get()
            ->map(function ($user, $index) {
                return [
                    'rank'                 => $index + 1,
                    'user_id'              => $user->id,
                    'username'             => $user->username,
                    'name'                 => $user->name,
                    'total_earned'         => (float) $user->total_earned,
                    'collaborations_count' => (int) $user->collaborations_count,
                    'avg_rating'           => $user->avg_rating ? round((float) $user->avg_rating, 2) : null,
                ];
            });

        return $this->successResponse($topCreators);
    }

    /**
     * Get top brands ranking.
     */
    public function topBrands(Request $request): JsonResponse
    {
        $limit = $request->input('limit', 10);
        $startDate = $request->input('start_date', now()->subMonths(6));
        $endDate = $request->input('end_date', now());

        $topBrands = User::select('users.*')
            ->selectRaw('COUNT(DISTINCT collaborations.uuid) as collaborations_count')
            ->selectRaw('COALESCE(SUM(CASE WHEN payments.status = "completed" THEN payments.amount ELSE 0 END), 0) as total_spent')
            ->selectRaw('COUNT(CASE WHEN collaborations.status = "COMPLETED" THEN 1 ELSE NULL END) as completed_collaborations')
            ->join('collaborations', 'users.id', '=', 'collaborations.brand_id')
            ->leftJoin('payments', 'collaborations.uuid', '=', 'payments.collaboration_uuid')
            ->where('users.user_type', 'BRAND')
            ->whereBetween('collaborations.created_at', [$startDate, $endDate])
            ->groupBy('users.id', 'users.name', 'users.email', 'users.username', 'users.user_type', 'users.email_verified_at', 'users.created_at', 'users.updated_at', 'users.current_organization_id', 'users.current_workspace_id', 'users.last_username_change_at')
            ->orderByDesc('total_spent')
            ->limit($limit)
            ->get()
            ->map(function ($user, $index) {
                $successRate = $user->collaborations_count > 0
                    ? round(($user->completed_collaborations / $user->collaborations_count) * 100, 2)
                    : 0;

                return [
                    'rank'                 => $index + 1,
                    'user_id'              => $user->id,
                    'username'             => $user->username,
                    'name'                 => $user->name,
                    'total_spent'          => (float) $user->total_spent,
                    'collaborations_count' => (int) $user->collaborations_count,
                    'success_rate'         => $successRate,
                ];
            });

        return $this->successResponse($topBrands);
    }
}
