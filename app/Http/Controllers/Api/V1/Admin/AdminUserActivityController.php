<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\BaseApiController;
use App\Models\Campaign;
use App\Models\Collaboration;
use App\Models\Message;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * @group Admin - User Activity Data
 *
 * Admin APIs for viewing user activity and collaboration information.
 */
class AdminUserActivityController extends BaseApiController
{
    /**
     * Get user collaboration statistics.
     */
    public function collaborationStats(string $uuid): JsonResponse
    {
        $user = User::where('uuid', $uuid)->firstOrFail();

        $stats = [
            'total_collaborations'  => 0,
            'by_status'             => [],
            'completion_rate'       => 0,
            'dispute_rate'          => 0,
            'average_rating'        => 0,
            'total_reviews'         => 0,
            'rating_distribution'   => [],
            'on_time_delivery_rate' => 0,
            'average_project_value' => 0,
        ];

        $collaborations = $user->creatorCollaborations();
        $stats['total_collaborations'] = $collaborations->count();

        if ($stats['total_collaborations'] > 0) {
            // Collaborations by status
            $statusCounts = $collaborations->select('status', DB::raw('COUNT(*) as count'))
                ->groupBy('status')
                ->get()
                ->mapWithKeys(fn ($item) => [$item->status => $item->count])
                ->toArray();

            $stats['by_status'] = $statusCounts;

            // Completion rate
            $completed = $statusCounts['COMPLETED'] ?? 0;
            $stats['completion_rate'] = round(($completed / $stats['total_collaborations']) * 100, 2);

            // Dispute rate
            $disputed = $statusCounts['DISPUTED'] ?? 0;
            $stats['dispute_rate'] = round(($disputed / $stats['total_collaborations']) * 100, 2);

            // Average rating (from creator_rating field)
            $ratingData = $collaborations->whereNotNull($user->user_type === 'CREATOR' ? 'creator_rating' : 'brand_rating')
                ->selectRaw('AVG(' . ($user->user_type === 'CREATOR' ? 'creator_rating' : 'brand_rating') . ') as avg_rating, COUNT(*) as total_reviews')
                ->first();

            $stats['average_rating'] = round($ratingData->avg_rating ?? 0, 2);
            $stats['total_reviews'] = $ratingData->total_reviews ?? 0;

            // Rating distribution
            if ($stats['total_reviews'] > 0) {
                $ratingField = $user->user_type === 'CREATOR' ? 'creator_rating' : 'brand_rating';
                $distribution = $collaborations->whereNotNull($ratingField)
                    ->select($ratingField . ' as rating', DB::raw('COUNT(*) as count'))
                    ->groupBy($ratingField)
                    ->get()
                    ->mapWithKeys(fn ($item) => [$item->rating => $item->count])
                    ->toArray();

                $stats['rating_distribution'] = $distribution;
            }

            // On-time delivery (completed before or on deadline)
            $onTimeCount = $collaborations->where('status', 'COMPLETED')
                ->whereNotNull('deadline')
                ->whereNotNull('updated_at')
                ->whereRaw('updated_at <= deadline')
                ->count();

            $totalWithDeadline = $collaborations->where('status', 'COMPLETED')
                ->whereNotNull('deadline')
                ->count();

            if ($totalWithDeadline > 0) {
                $stats['on_time_delivery_rate'] = round(($onTimeCount / $totalWithDeadline) * 100, 2);
            }

            // Average project value
            $stats['average_project_value'] = round($collaborations->where('status', 'COMPLETED')->avg('agreed_price') ?? 0, 2);
        }

        return $this->successResponse($stats);
    }

    /**
     * Get user collaborations list.
     */
    public function collaborations(string $uuid, Request $request): JsonResponse
    {
        $user = User::where('uuid', $uuid)->firstOrFail();

        $perPage = $request->input('per_page', 10);
        $status = $request->input('status');

        $query = $user->creatorCollaborations()
            ->with(['campaign', 'service', 'brand', 'payment']);

        if ($status) {
            $query->where('status', strtoupper($status));
        }

        $collaborations = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return $this->successResponse($collaborations);
    }

    /**
     * Get user services (creators only).
     */
    public function services(string $uuid, Request $request): JsonResponse
    {
        $user = User::where('uuid', $uuid)->firstOrFail();

        if ($user->user_type !== 'CREATOR') {
            return $this->errorResponse('User is not a creator', 400);
        }

        $perPage = $request->input('per_page', 10);

        $services = Service::where('creator_id', $user->id)
            ->with('workspace')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return $this->successResponse($services);
    }

    /**
     * Get user campaigns (brands only).
     */
    public function campaigns(string $uuid, Request $request): JsonResponse
    {
        $user = User::where('uuid', $uuid)->firstOrFail();

        $perPage = $request->input('per_page', 10);

        // Get campaigns from all owned organizations
        $ownedOrganizations = $user->ownedOrganizations()->pluck('id');

        $campaigns = Campaign::whereIn('brand_id', $ownedOrganizations)
            ->with('workspace')
            ->withCount('collaborations')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return $this->successResponse($campaigns);
    }

    /**
     * Get user activity timeline.
     */
    public function activityTimeline(string $uuid, Request $request): JsonResponse
    {
        $user = User::where('uuid', $uuid)->firstOrFail();

        $limit = $request->input('limit', 50);

        $timeline = [];

        // Account created
        $timeline[] = [
            'type'        => 'account_created',
            'description' => 'Account created',
            'timestamp'   => $user->created_at->toIso8601String(),
            'metadata'    => ['user_type' => $user->user_type],
        ];

        // Email verified
        if ($user->email_verified_at) {
            $timeline[] = [
                'type'        => 'email_verified',
                'description' => 'Email verified',
                'timestamp'   => $user->email_verified_at->toIso8601String(),
                'metadata'    => [],
            ];
        }

        // Recent collaborations
        $recentCollaborations = $user->creatorCollaborations()
            ->latest()
            ->limit(10)
            ->get();

        foreach ($recentCollaborations as $collab) {
            $timeline[] = [
                'type'        => 'collaboration_' . strtolower($collab->status),
                'description' => "Collaboration {$collab->status}",
                'timestamp'   => $collab->updated_at->toIso8601String(),
                'metadata'    => [
                    'collaboration_uuid' => $collab->uuid,
                    'campaign_title'     => $collab->campaign->title ?? 'N/A',
                    'amount'             => $collab->agreed_price,
                ],
            ];
        }

        // Sort by timestamp desc
        usort($timeline, fn ($a, $b) => strtotime($b['timestamp']) - strtotime($a['timestamp']));

        // Limit results
        $timeline = array_slice($timeline, 0, $limit);

        return $this->successResponse($timeline);
    }

    /**
     * Get user messages overview.
     */
    public function messagesOverview(string $uuid): JsonResponse
    {
        $user = User::where('uuid', $uuid)->firstOrFail();

        $overview = [
            'total_messages_sent'     => Message::where('sender_id', $user->id)->count(),
            'total_messages_received' => Message::where('receiver_id', $user->id)->count(),
            'unread_count'            => Message::where('receiver_id', $user->id)->whereNull('read_at')->count(),
            'active_conversations'    => 0,
            'recent_conversations'    => [],
        ];

        // Get active conversations (collaborations with recent messages)
        $activeCollabIds = $user->creatorCollaborations()
            ->whereIn('status', ['ACCEPTED', 'IN_PROGRESS', 'DELIVERED'])
            ->pluck('id');

        $overview['active_conversations'] = Message::whereIn('collaboration_id', $activeCollabIds)
            ->distinct('collaboration_id')
            ->count('collaboration_id');

        // Get recent conversations
        $recentMessages = Message::where(function ($query) use ($user): void {
            $query->where('sender_id', $user->id)
                ->orWhere('receiver_id', $user->id);
        })
            ->with(['collaboration.campaign', 'sender', 'receiver'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($message) use ($user) {
                return [
                    'collaboration_uuid' => $message->collaboration->uuid ?? null,
                    'campaign_title'     => $message->collaboration->campaign->title ?? 'N/A',
                    'other_party'        => $message->sender_id === $user->id ? $message->receiver->name : $message->sender->name,
                    'last_message'       => substr($message->message, 0, 100),
                    'timestamp'          => $message->created_at->toIso8601String(),
                    'read'               => $message->read_at !== null,
                ];
            });

        $overview['recent_conversations'] = $recentMessages;

        return $this->successResponse($overview);
    }
}
