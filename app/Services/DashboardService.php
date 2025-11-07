<?php

namespace App\Services;

use App\Models\Collaboration;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Workspace;

class DashboardService
{
    /**
     * Get dashboard statistics for a workspace.
     *
     * @return array{connections_count: int, members_count: int, workspace_name: string}
     */
    public function getWorkspaceStats(?Workspace $workspace): array
    {
        if (!$workspace) {
            return $this->getEmptyWorkspaceStats();
        }

        return [
            'connections_count' => 0, // TODO: Implement connections for CollabVista
            'members_count'     => $workspace->users()->count(),
            'workspace_name'    => $workspace->name,
        ];
    }

    /**
     * Get organization statistics.
     *
     * @return array{workspaces_count: int, members_count: int, organization_name: string, current_plan: string|null}
     */
    public function getOrganizationStats(User $user): array
    {
        $organization = $user->currentOrganization;

        if (!$organization) {
            return $this->getEmptyOrganizationStats();
        }

        $currentPlan = $organization->getCurrentPlan();

        return [
            'workspaces_count'  => $organization->workspaces()->count(),
            'members_count'     => $organization->users()->count(),
            'organization_name' => $organization->name,
            'current_plan'      => $currentPlan?->name,
        ];
    }

    /**
     * Get empty workspace stats structure.
     *
     * @return array{connections_count: int, members_count: int, workspace_name: string}
     */
    private function getEmptyWorkspaceStats(): array
    {
        return [
            'connections_count' => 0,
            'members_count'     => 0,
            'workspace_name'    => 'No workspace selected',
        ];
    }

    /**
     * Get empty organization stats structure.
     *
     * @return array{workspaces_count: int, members_count: int, organization_name: string, current_plan: string|null}
     */
    private function getEmptyOrganizationStats(): array
    {
        return [
            'workspaces_count'  => 0,
            'members_count'     => 0,
            'organization_name' => 'No organization selected',
            'current_plan'      => null,
        ];
    }

    /**
     * Get CollabVista-specific stats for creators.
     *
     * @return array{
     *     total_collaborations: int,
     *     active_collaborations: int,
     *     completed_collaborations: int,
     *     total_earnings: float,
     *     pending_earnings: float,
     *     wallet_balance: float,
     *     active_services: int,
     *     average_rating: float|null
     * }
     */
    public function getCreatorStats(User $user): array
    {
        $collaborations = Collaboration::where('creator_id', $user->id);

        $wallet = Wallet::where('user_id', $user->id)->first();

        return [
            'total_collaborations'     => $collaborations->count(),
            'active_collaborations'    => $collaborations->whereIn('status', ['ACCEPTED', 'IN_PROGRESS', 'DELIVERED'])->count(),
            'completed_collaborations' => $collaborations->where('status', 'COMPLETED')->count(),
            'total_earnings'           => $collaborations->where('status', 'COMPLETED')->sum('agreed_price') ?? 0,
            'pending_earnings'         => $collaborations->whereIn('status', ['IN_PROGRESS', 'DELIVERED'])->sum('agreed_price') ?? 0,
            'wallet_balance'           => $wallet?->balance ?? 0,
            'active_services'          => $user->services()->where('is_active', true)->count(),
            'average_rating'           => $user->creatorProfile?->rating,
        ];
    }

    /**
     * Get CollabVista-specific stats for brands.
     *
     * @return array{
     *     total_campaigns: int,
     *     active_campaigns: int,
     *     total_collaborations: int,
     *     active_collaborations: int,
     *     completed_collaborations: int,
     *     total_spent: float,
     *     pending_payments: float
     * }
     */
    public function getBrandStats(User $user): array
    {
        $organization = $user->currentOrganization;

        if (!$organization) {
            return [
                'total_campaigns'          => 0,
                'active_campaigns'         => 0,
                'total_collaborations'     => 0,
                'active_collaborations'    => 0,
                'completed_collaborations' => 0,
                'total_spent'              => 0,
                'pending_payments'         => 0,
            ];
        }

        $campaigns = $organization->campaigns();
        $collaborations = Collaboration::where('brand_id', $user->id);

        return [
            'total_campaigns'          => $campaigns->count(),
            'active_campaigns'         => $campaigns->whereIn('status', ['OPEN', 'IN_PROGRESS'])->count(),
            'total_collaborations'     => $collaborations->count(),
            'active_collaborations'    => $collaborations->whereIn('status', ['ACCEPTED', 'IN_PROGRESS', 'DELIVERED'])->count(),
            'completed_collaborations' => $collaborations->where('status', 'COMPLETED')->count(),
            'total_spent'              => $collaborations->where('status', 'COMPLETED')->sum('agreed_price') ?? 0,
            'pending_payments'         => $collaborations->where('status', 'ACCEPTED')->sum('agreed_price') ?? 0,
        ];
    }

    /**
     * Get recent activity for user.
     *
     * @return array<int, array{
     *     type: string,
     *     title: string,
     *     description: string,
     *     time: string,
     *     link: string|null
     * }>
     */
    public function getRecentActivity(User $user): array
    {
        $activities = [];

        // Get recent collaborations
        $recentCollaborations = Collaboration::where(function ($query) use ($user): void {
            $query->where('creator_id', $user->id)
                ->orWhere('brand_id', $user->id);
        })
            ->orderBy('updated_at', 'desc')
            ->limit(5)
            ->get();

        foreach ($recentCollaborations as $collab) {
            $isCreator = $collab->creator_id === $user->id;
            $activities[] = [
                'type'        => 'collaboration',
                'title'       => $this->getCollaborationActivityTitle($collab, $isCreator),
                'description' => $collab->brief ? substr($collab->brief, 0, 100) . '...' : 'No description',
                'time'        => $collab->updated_at->diffForHumans(),
                'link'        => "/collaborations/{$collab->uuid}",
            ];
        }

        // Sort by time and limit to 5 most recent
        usort($activities, fn ($a, $b) => strcmp($b['time'], $a['time']));

        return array_slice($activities, 0, 5);
    }

    /**
     * Get activity title based on collaboration status.
     */
    private function getCollaborationActivityTitle(Collaboration $collab, bool $isCreator): string
    {
        return match ($collab->status) {
            'PENDING'     => $isCreator ? 'New collaboration request' : 'Collaboration request sent',
            'ACCEPTED'    => $isCreator ? 'You accepted a collaboration' : 'Collaboration accepted',
            'IN_PROGRESS' => 'Collaboration in progress',
            'DELIVERED'   => $isCreator ? 'You submitted deliverables' : 'Deliverables submitted',
            'COMPLETED'   => 'Collaboration completed',
            'CANCELLED'   => 'Collaboration cancelled',
            'DISPUTED'    => 'Collaboration under dispute',
            default       => 'Collaboration updated',
        };
    }

    /**
     * Get dashboard data for API response.
     *
     * @return array<string, mixed>
     */
    public function getDashboardData(User $user, ?Workspace $workspace): array
    {
        $userType = $user->user_type;

        $dashboardData = [
            'title' => 'Dashboard',
            'user'  => [
                'name'      => $user->name,
                'email'     => $user->email,
                'uuid'      => $user->uuid,
                'user_type' => $userType,
            ],
            'organization_stats' => $this->getOrganizationStats($user),
            'workspace_stats'    => $this->getWorkspaceStats($workspace),
            'recent_activity'    => $this->getRecentActivity($user),
            'links'              => [
                'api_health' => url('/api/v1/health'),
            ],
        ];

        // Add user type-specific stats
        if ($userType === 'CREATOR') {
            $dashboardData['creator_stats'] = $this->getCreatorStats($user);
        } elseif ($userType === 'BRAND') {
            $dashboardData['brand_stats'] = $this->getBrandStats($user);
        }

        return $dashboardData;
    }
}
