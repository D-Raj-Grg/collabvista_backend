<?php

namespace App\Services;

use App\Models\BrandProfile;
use App\Models\Collaboration;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RatingService
{
    /**
     * Update creator's average rating and total reviews.
     */
    public function updateCreatorRating(int $creatorUserId): void
    {
        $creator = User::findOrFail($creatorUserId);
        $creatorProfile = $creator->creatorProfile;

        if (!$creatorProfile) {
            return;
        }

        // Get all completed collaborations where this user was the creator
        $stats = Collaboration::where('creator_id', $creatorUserId)
            ->where('status', 'COMPLETED')
            ->whereNotNull('creator_rating') // Brand rated the creator
            ->select([
                DB::raw('AVG(creator_rating) as average_rating'),
                DB::raw('COUNT(*) as total_reviews'),
            ])
            ->first();

        // Get total completed collaborations (with or without rating)
        $totalCollaborations = Collaboration::where('creator_id', $creatorUserId)
            ->where('status', 'COMPLETED')
            ->count();

        $creatorProfile->update([
            'rating_avg'           => $stats->average_rating ? round($stats->average_rating, 2) : 0,
            'total_reviews'        => $stats->total_reviews ?? 0,
            'total_collaborations' => $totalCollaborations,
        ]);
    }

    /**
     * Update brand's average rating and total reviews.
     */
    public function updateBrandRating(int $brandOrganizationId): void
    {
        $brandProfile = BrandProfile::where('organization_id', $brandOrganizationId)->first();

        if (!$brandProfile) {
            return;
        }

        // Get all completed collaborations where this organization was the brand
        $stats = Collaboration::where('brand_id', $brandOrganizationId)
            ->where('status', 'COMPLETED')
            ->whereNotNull('brand_rating') // Creator rated the brand
            ->select([
                DB::raw('AVG(brand_rating) as average_rating'),
                DB::raw('COUNT(*) as total_reviews'),
            ])
            ->first();

        // Get total completed collaborations (with or without rating)
        $totalCollaborations = Collaboration::where('brand_id', $brandOrganizationId)
            ->where('status', 'COMPLETED')
            ->count();

        $brandProfile->update([
            'rating_avg'           => $stats->average_rating ? round($stats->average_rating, 2) : 0,
            'total_reviews'        => $stats->total_reviews ?? 0,
            'total_collaborations' => $totalCollaborations,
        ]);
    }

    /**
     * Get paginated reviews for a creator.
     *
     * @return array{reviews: array, total: int, average_rating: float}
     */
    public function getCreatorReviews(int $creatorUserId, int $page = 1, int $perPage = 10): array
    {
        $collaborations = Collaboration::where('creator_id', $creatorUserId)
            ->where('status', 'COMPLETED')
            ->whereNotNull('creator_rating')
            ->with(['brand.organization', 'campaign'])
            ->orderBy('updated_at', 'desc')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        $total = Collaboration::where('creator_id', $creatorUserId)
            ->where('status', 'COMPLETED')
            ->whereNotNull('creator_rating')
            ->count();

        $averageRating = Collaboration::where('creator_id', $creatorUserId)
            ->where('status', 'COMPLETED')
            ->whereNotNull('creator_rating')
            ->avg('creator_rating');

        $reviews = $collaborations->map(function ($collab) {
            return [
                'uuid'          => $collab->uuid,
                'rating'        => $collab->creator_rating,
                'review'        => $collab->creator_review,
                'collaboration' => [
                    'brief'    => $collab->brief,
                    'campaign' => $collab->campaign ? [
                        'title' => $collab->campaign->title,
                    ] : null,
                ],
                'reviewer' => [
                    'name' => $collab->brand?->organization?->name ?? 'Brand',
                    'type' => 'brand',
                ],
                'created_at'       => $collab->updated_at->toIso8601String(),
                'created_at_human' => $collab->updated_at->diffForHumans(),
            ];
        })->toArray();

        return [
            'reviews'        => $reviews,
            'total'          => $total,
            'average_rating' => $averageRating ? round($averageRating, 2) : 0,
            'page'           => $page,
            'per_page'       => $perPage,
            'total_pages'    => ceil($total / $perPage),
        ];
    }

    /**
     * Get paginated reviews for a brand.
     *
     * @return array{reviews: array, total: int, average_rating: float}
     */
    public function getBrandReviews(int $brandOrganizationId, int $page = 1, int $perPage = 10): array
    {
        $collaborations = Collaboration::where('brand_id', $brandOrganizationId)
            ->where('status', 'COMPLETED')
            ->whereNotNull('brand_rating')
            ->with(['creator.user', 'campaign'])
            ->orderBy('updated_at', 'desc')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        $total = Collaboration::where('brand_id', $brandOrganizationId)
            ->where('status', 'COMPLETED')
            ->whereNotNull('brand_rating')
            ->count();

        $averageRating = Collaboration::where('brand_id', $brandOrganizationId)
            ->where('status', 'COMPLETED')
            ->whereNotNull('brand_rating')
            ->avg('brand_rating');

        $reviews = $collaborations->map(function ($collab) {
            return [
                'uuid'          => $collab->uuid,
                'rating'        => $collab->brand_rating,
                'review'        => $collab->brand_review,
                'collaboration' => [
                    'brief'    => $collab->brief,
                    'campaign' => $collab->campaign ? [
                        'title' => $collab->campaign->title,
                    ] : null,
                ],
                'reviewer' => [
                    'name' => $collab->creator?->user?->name ?? 'Creator',
                    'type' => 'creator',
                ],
                'created_at'       => $collab->updated_at->toIso8601String(),
                'created_at_human' => $collab->updated_at->diffForHumans(),
            ];
        })->toArray();

        return [
            'reviews'        => $reviews,
            'total'          => $total,
            'average_rating' => $averageRating ? round($averageRating, 2) : 0,
            'page'           => $page,
            'per_page'       => $perPage,
            'total_pages'    => ceil($total / $perPage),
        ];
    }
}
