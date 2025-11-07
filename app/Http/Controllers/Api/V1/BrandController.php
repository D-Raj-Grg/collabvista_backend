<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseApiController;
use App\Models\BrandProfile;
use App\Services\RatingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Brand Profiles
 *
 * APIs for managing brand profiles.
 */
class BrandController extends BaseApiController
{
    /**
     * Get own brand profile.
     *
     * Retrieve the authenticated brand's profile.
     *
     * @response 200 {
     *   "success": true,
     *   "message": "",
     *   "data": {
     *     "uuid": "550e8400-e29b-41d4-a716-446655440000",
     *     "industry": "Fashion & Retail",
     *     "company_size": "51-200",
     *     "description": "Leading sustainable fashion brand in Nepal",
     *     "target_audience": "Women aged 25-40 interested in sustainable fashion",
     *     "goals": ["awareness", "sales"],
     *     "verified": true,
     *     "rating_avg": "4.60"
     *   }
     * }
     */
    public function show(Request $request): JsonResponse
    {
        // Ensure user is brand
        if (auth()->user()->user_type !== 'BRAND') {
            return $this->forbiddenResponse('Only brands can access their profile');
        }

        $organization = $this->getCurrentOrganization();

        if (!$organization) {
            return $this->errorResponse('Please select an organization first');
        }

        $profile = BrandProfile::where('organization_id', $organization->id)->first();

        if (!$profile) {
            return $this->notFoundResponse('Brand profile not found. Please create your profile first.');
        }

        return $this->successResponse($profile);
    }

    /**
     * Create or update brand profile.
     *
     * Create a new brand profile or update existing one.
     *
     * @bodyParam industry string optional Industry sector. Example: Fashion & Retail
     * @bodyParam company_size string optional Company size range. Example: 51-200
     * @bodyParam description string optional Brand description (max 1000 chars). Example: Leading sustainable fashion brand in Nepal
     * @bodyParam target_audience string optional Target audience description. Example: Women aged 25-40 interested in sustainable fashion
     * @bodyParam goals array optional Marketing goals. Example: ["awareness", "sales", "engagement"]
     * @bodyParam typical_budget_range string optional Typical campaign budget range. Example: NPR 50,000 - 200,000
     * @bodyParam preferred_creator_categories array optional Preferred creator categories. Example: ["fashion", "lifestyle"]
     *
     * @response 200 {
     *   "success": true,
     *   "message": "Brand profile saved successfully",
     *   "data": {
     *     "uuid": "550e8400-e29b-41d4-a716-446655440000",
     *     "industry": "Fashion & Retail",
     *     "description": "Leading sustainable fashion brand in Nepal"
     *   }
     * }
     */
    public function store(Request $request): JsonResponse
    {
        // Ensure user is brand
        if (auth()->user()->user_type !== 'BRAND') {
            return $this->forbiddenResponse('Only brands can create/update profiles');
        }

        // Validate request
        $validated = $request->validate([
            'industry'                       => 'nullable|string|max:200',
            'company_size'                   => 'nullable|string|max:50',
            'description'                    => 'nullable|string|max:1000',
            'target_audience'                => 'nullable|string|max:500',
            'goals'                          => 'nullable|array',
            'goals.*'                        => 'string|max:100',
            'typical_budget_range'           => 'nullable|string|max:200',
            'preferred_creator_categories'   => 'nullable|array',
            'preferred_creator_categories.*' => 'string|max:100',
        ]);

        $organization = $this->getCurrentOrganization();

        if (!$organization) {
            return $this->errorResponse('Please select an organization first');
        }

        // Create or update profile
        $profile = BrandProfile::updateOrCreate(
            ['organization_id' => $organization->id],
            [
                'industry'                     => $validated['industry'] ?? null,
                'company_size'                 => $validated['company_size'] ?? null,
                'description'                  => $validated['description'] ?? null,
                'target_audience'              => $validated['target_audience'] ?? null,
                'goals'                        => $validated['goals'] ?? null,
                'typical_budget_range'         => $validated['typical_budget_range'] ?? null,
                'preferred_creator_categories' => $validated['preferred_creator_categories'] ?? null,
            ]
        );

        return $this->successResponse($profile, 'Brand profile saved successfully');
    }

    /**
     * Get public brand profile.
     *
     * Get a single brand's public profile by UUID or organization slug.
     *
     * @urlParam identifier string required Brand profile UUID or organization slug. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @response 200 {
     *   "success": true,
     *   "message": "",
     *   "data": {
     *     "uuid": "550e8400-e29b-41d4-a716-446655440000",
     *     "industry": "Fashion & Retail",
     *     "description": "Leading sustainable fashion brand",
     *     "verified": true,
     *     "rating_avg": "4.60",
     *     "total_collaborations": 15
     *   }
     * }
     */
    public function showPublic(string $identifier): JsonResponse
    {
        // Try to find by UUID first, then by organization slug
        $profile = BrandProfile::where('uuid', $identifier)
            ->orWhereHas('organization', function ($q) use ($identifier): void {
                $q->where('slug', $identifier);
            })
            ->with('organization')
            ->first();

        if (!$profile) {
            return $this->notFoundResponse('Brand profile not found');
        }

        return $this->successResponse($profile);
    }

    /**
     * Get reviews for a brand.
     *
     * Retrieve paginated reviews for a brand (public endpoint).
     *
     * @urlParam identifier string required Brand profile UUID or organization slug. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @queryParam page integer optional Page number (default: 1). Example: 1
     * @queryParam per_page integer optional Items per page (default: 10). Example: 10
     *
     * @response 200 {
     *   "success": true,
     *   "message": "",
     *   "data": {
     *     "reviews": [
     *       {
     *         "uuid": "123e4567-e89b-12d3-a456-426614174000",
     *         "rating": 5,
     *         "review": "Great brand to work with!",
     *         "reviewer": {"name": "John Creator", "type": "creator"},
     *         "created_at_human": "2 days ago"
     *       }
     *     ],
     *     "total": 10,
     *     "average_rating": 4.6,
     *     "page": 1,
     *     "per_page": 10,
     *     "total_pages": 1
     *   }
     * }
     */
    public function getReviews(string $identifier, Request $request): JsonResponse
    {
        $page = $request->input('page', 1);
        $perPage = $request->input('per_page', 10);

        // Find brand by organization slug or UUID
        $profile = BrandProfile::query()
            ->whereHas('organization', function ($query) use ($identifier): void {
                $query->where('slug', $identifier)
                    ->orWhere('uuid', $identifier);
            })
            ->with('organization')
            ->first();

        if (!$profile) {
            return $this->notFoundResponse('Brand profile not found');
        }

        $ratingService = app(RatingService::class);
        $reviews = $ratingService->getBrandReviews($profile->organization_id, $page, $perPage);

        return $this->successResponse($reviews);
    }
}
