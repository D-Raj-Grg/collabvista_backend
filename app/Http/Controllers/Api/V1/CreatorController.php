<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseApiController;
use App\Models\CreatorProfile;
use App\Services\RatingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Creator Profiles
 *
 * APIs for managing creator profiles and public creator discovery.
 */
class CreatorController extends BaseApiController
{
    /**
     * Get own creator profile.
     *
     * Retrieve the authenticated creator's profile.
     *
     * @response 200 {
     *   "success": true,
     *   "message": "",
     *   "data": {
     *     "uuid": "550e8400-e29b-41d4-a716-446655440000",
     *     "bio": "Fashion content creator specializing in sustainable fashion",
     *     "tagline": "Sustainable Fashion Advocate",
     *     "location": "Kathmandu, Nepal",
     *     "categories": ["fashion", "lifestyle"],
     *     "platforms": [{"platform": "instagram", "handle": "@creator", "followers": 50000}],
     *     "hourly_rate": "2000.00",
     *     "availability_status": "AVAILABLE",
     *     "rating_avg": "4.80"
     *   }
     * }
     */
    public function show(Request $request): JsonResponse
    {
        // Ensure user is creator
        if (auth()->user()->user_type !== 'CREATOR') {
            return $this->forbiddenResponse('Only creators can access their profile');
        }

        $profile = CreatorProfile::where('user_id', auth()->id())->first();

        if (!$profile) {
            return $this->notFoundResponse('Creator profile not found. Please create your profile first.');
        }

        return $this->successResponse($profile);
    }

    /**
     * Create or update creator profile.
     *
     * Create a new creator profile or update existing one.
     *
     * @bodyParam bio string optional Creator bio (max 1000 chars). Example: Fashion content creator specializing in sustainable fashion
     * @bodyParam tagline string optional Short tagline (max 100 chars). Example: Sustainable Fashion Advocate
     * @bodyParam location string optional City/region. Example: Kathmandu, Nepal
     * @bodyParam languages array optional Languages spoken. Example: ["English", "Nepali"]
     * @bodyParam categories array optional Content categories. Example: ["fashion", "lifestyle", "travel"]
     * @bodyParam platforms array optional Social platforms with stats. Example: [{"platform": "instagram", "handle": "@creator", "followers": 50000}]
     * @bodyParam content_samples array optional URLs to portfolio samples. Example: ["https://example.com/sample1.jpg"]
     * @bodyParam hourly_rate number optional Hourly rate in NPR. Example: 2000
     * @bodyParam project_rate number optional Per-project rate in NPR. Example: 10000
     * @bodyParam availability_status string optional Availability (AVAILABLE/BUSY/NOT_AVAILABLE). Example: AVAILABLE
     *
     * @response 200 {
     *   "success": true,
     *   "message": "Creator profile updated successfully",
     *   "data": {
     *     "uuid": "550e8400-e29b-41d4-a716-446655440000",
     *     "bio": "Fashion content creator specializing in sustainable fashion"
     *   }
     * }
     */
    public function store(Request $request): JsonResponse
    {
        // Ensure user is creator
        if (auth()->user()->user_type !== 'CREATOR') {
            return $this->forbiddenResponse('Only creators can create/update profiles');
        }

        // Validate request
        $validated = $request->validate([
            'bio'                   => 'nullable|string|max:1000',
            'tagline'               => 'nullable|string|max:100',
            'location'              => 'nullable|string|max:200',
            'languages'             => 'nullable|array',
            'languages.*'           => 'string|max:50',
            'categories'            => 'nullable|array',
            'categories.*'          => 'string|max:100',
            'platforms'             => 'nullable|array',
            'platforms.*.platform'  => 'required|string',
            'platforms.*.handle'    => 'required|string',
            'platforms.*.followers' => 'nullable|integer|min:0',
            'content_samples'       => 'nullable|array',
            'content_samples.*'     => 'string|url|max:500',
            'hourly_rate'           => 'nullable|numeric|min:0',
            'project_rate'          => 'nullable|numeric|min:0',
            'availability_status'   => 'nullable|string|in:AVAILABLE,BUSY,NOT_AVAILABLE',
        ]);

        $organization = $this->getCurrentOrganization();

        if (!$organization) {
            return $this->errorResponse('Please select an organization first');
        }

        // Create or update profile
        $profile = CreatorProfile::updateOrCreate(
            ['user_id' => auth()->id()],
            [
                'organization_id'     => $organization->id,
                'bio'                 => $validated['bio'] ?? null,
                'tagline'             => $validated['tagline'] ?? null,
                'location'            => $validated['location'] ?? null,
                'languages'           => $validated['languages'] ?? null,
                'categories'          => $validated['categories'] ?? null,
                'platforms'           => $validated['platforms'] ?? null,
                'content_samples'     => $validated['content_samples'] ?? null,
                'hourly_rate'         => $validated['hourly_rate'] ?? null,
                'project_rate'        => $validated['project_rate'] ?? null,
                'availability_status' => $validated['availability_status'] ?? 'AVAILABLE',
            ]
        );

        return $this->successResponse($profile, 'Creator profile saved successfully');
    }

    /**
     * Search/filter creators (public).
     *
     * Public endpoint for searching and filtering creators. Used for creator discovery.
     *
     * @queryParam search string optional Search in bio/tagline. Example: fashion
     * @queryParam categories array optional Filter by categories. Example: fashion,lifestyle
     * @queryParam platforms array optional Filter by platforms. Example: instagram,tiktok
     * @queryParam location string optional Filter by location. Example: Kathmandu
     * @queryParam min_followers integer optional Minimum followers. Example: 10000
     * @queryParam max_followers integer optional Maximum followers. Example: 100000
     * @queryParam min_rate number optional Minimum rate. Example: 1000
     * @queryParam max_rate number optional Maximum rate. Example: 5000
     * @queryParam availability string optional Filter by availability. Example: AVAILABLE
     * @queryParam min_rating number optional Minimum rating. Example: 4.0
     * @queryParam sort string optional Sort by (rating/price_low/price_high/followers/recent). Example: rating
     * @queryParam per_page integer optional Results per page (default 20). Example: 10
     *
     * @response 200 {
     *   "success": true,
     *   "message": "",
     *   "data": [
     *     {
     *       "uuid": "550e8400-e29b-41d4-a716-446655440000",
     *       "tagline": "Sustainable Fashion Advocate",
     *       "location": "Kathmandu",
     *       "categories": ["fashion", "lifestyle"],
     *       "rating_avg": "4.80",
     *       "total_collaborations": 25
     *     }
     *   ],
     *   "meta": {
     *     "current_page": 1,
     *     "total": 50,
     *     "per_page": 20
     *   }
     * }
     */
    public function index(Request $request): JsonResponse
    {
        $query = CreatorProfile::query()->with('user', 'organization');

        // Search in bio and tagline
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search): void {
                $q->where('bio', 'like', "%{$search}%")
                    ->orWhere('tagline', 'like', "%{$search}%");
            });
        }

        // Filter by categories
        if ($request->filled('categories')) {
            $categories = is_array($request->categories)
                ? $request->categories
                : explode(',', $request->categories);

            $query->where(function ($q) use ($categories): void {
                foreach ($categories as $category) {
                    $q->orWhereJsonContains('categories', trim($category));
                }
            });
        }

        // Filter by platforms
        if ($request->filled('platforms')) {
            $platforms = is_array($request->platforms)
                ? $request->platforms
                : explode(',', $request->platforms);

            $query->where(function ($q) use ($platforms): void {
                foreach ($platforms as $platform) {
                    $q->orWhereRaw("JSON_SEARCH(platforms, 'one', ?, null, '$[*].platform') IS NOT NULL", [trim($platform)]);
                }
            });
        }

        // Filter by location
        if ($request->filled('location')) {
            $query->where('location', 'like', "%{$request->location}%");
        }

        // Filter by rate range
        if ($request->filled('min_rate')) {
            $query->where(function ($q) use ($request): void {
                $q->where('hourly_rate', '>=', $request->min_rate)
                    ->orWhere('project_rate', '>=', $request->min_rate);
            });
        }

        if ($request->filled('max_rate')) {
            $query->where(function ($q) use ($request): void {
                $q->where('hourly_rate', '<=', $request->max_rate)
                    ->orWhere('project_rate', '<=', $request->max_rate);
            });
        }

        // Filter by availability
        if ($request->filled('availability')) {
            $query->where('availability_status', $request->availability);
        }

        // Filter by minimum rating
        if ($request->filled('min_rating')) {
            $query->where('rating_avg', '>=', $request->min_rating);
        }

        // Sorting
        $sort = $request->get('sort', 'recent');
        switch ($sort) {
            case 'rating':
                $query->orderBy('rating_avg', 'desc');
                break;
            case 'price_low':
                $query->orderBy('hourly_rate', 'asc');
                break;
            case 'price_high':
                $query->orderBy('hourly_rate', 'desc');
                break;
            case 'recent':
            default:
                $query->orderBy('created_at', 'desc');
                break;
        }

        $perPage = $request->get('per_page', 20);
        $creators = $query->paginate($perPage);

        return $this->paginatedResponse($creators, 'Creators retrieved successfully');
    }

    /**
     * Get public creator profile.
     *
     * Get a single creator's public profile by username, UUID, or organization slug.
     *
     * @urlParam identifier string required Creator username, profile UUID, or organization slug. Example: johndoe or 550e8400-e29b-41d4-a716-446655440000
     *
     * @response 200 {
     *   "success": true,
     *   "message": "",
     *   "data": {
     *     "uuid": "550e8400-e29b-41d4-a716-446655440000",
     *     "bio": "Fashion content creator",
     *     "tagline": "Sustainable Fashion Advocate",
     *     "categories": ["fashion"],
     *     "platforms": [{"platform": "instagram", "handle": "@creator", "followers": 50000}],
     *     "rating_avg": "4.80",
     *     "total_collaborations": 25
     *   }
     * }
     */
    public function showPublic(string $identifier): JsonResponse
    {
        // Check if identifier is a valid UUID format
        $isUuid = preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $identifier);

        // Build query: try UUID (if valid format), then username, then organization slug
        $profile = CreatorProfile::query()
            ->when($isUuid, function ($query) use ($identifier) {
                $query->where('uuid', $identifier);
            })
            ->orWhereHas('user', function ($q) use ($identifier): void {
                $q->where('username', $identifier);
            })
            ->orWhereHas('organization', function ($q) use ($identifier): void {
                $q->where('slug', $identifier);
            })
            ->with('user', 'organization')
            ->first();

        if (!$profile) {
            return $this->notFoundResponse('Creator profile not found');
        }

        // Format response to match frontend expectations (User with nested creator_profile)
        $user = $profile->user;
        if (!$user) {
            return $this->notFoundResponse('Creator not found');
        }

        // Add creator_profile to user data
        $userData = $user->toArray();
        $userData['creator_profile'] = $profile->toArray();
        $userData['organization'] = $profile->organization?->toArray();

        return $this->successResponse($userData);
    }

    /**
     * Get reviews for a creator.
     */
    public function getReviews(string $identifier, Request $request): JsonResponse
    {
        $page = $request->input('page', 1);
        $perPage = $request->input('per_page', 10);

        // Find creator by username or UUID
        $profile = CreatorProfile::query()
            ->whereHas('user', function ($query) use ($identifier): void {
                $query->where('username', $identifier);
            })
            ->orWhereHas('organization', function ($query) use ($identifier): void {
                $query->where('slug', $identifier)
                    ->orWhere('uuid', $identifier);
            })
            ->with(['user', 'organization'])
            ->first();

        if (!$profile) {
            return $this->notFoundResponse('Creator profile not found');
        }

        $ratingService = app(RatingService::class);
        $reviews = $ratingService->getCreatorReviews($profile->user_id, $page, $perPage);

        return $this->successResponse($reviews);
    }
}
