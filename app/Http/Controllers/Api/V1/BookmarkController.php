<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CreatorBookmark;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * @group Creator Bookmarks
 *
 * APIs for managing bookmarked creators (for brands).
 */
class BookmarkController extends Controller
{
    /**
     * Get bookmarked creators.
     *
     * Get list of creators bookmarked by the authenticated brand user.
     *
     * @queryParam per_page int Number of bookmarks per page (default: 20). Example: 10
     *
     * @response 200 {
     *   "success": true,
     *   "data": {
     *     "current_page": 1,
     *     "data": [
     *       {
     *         "id": 1,
     *         "user_id": 5,
     *         "creator_id": 42,
     *         "created_at": "2025-10-20T10:30:00.000000Z",
     *         "creator": {
     *           "id": 42,
     *           "uuid": "abc-123",
     *           "first_name": "Jane",
     *           "last_name": "Doe",
     *           "email": "jane@example.com",
     *           "user_type": "CREATOR"
     *         }
     *       }
     *     ],
     *     "per_page": 20,
     *     "total": 8
     *   }
     * }
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->input('per_page', 20);

        $bookmarks = CreatorBookmark::where('user_id', $request->user()->id)
            ->with('creator:id,uuid,first_name,last_name,email,user_type')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data'    => $bookmarks,
        ]);
    }

    /**
     * Bookmark a creator.
     *
     * Add a creator to the authenticated brand user's bookmarks.
     *
     * @bodyParam creator_uuid string required The UUID of the creator to bookmark. Example: abc-123-def-456
     *
     * @response 201 {
     *   "success": true,
     *   "message": "Creator bookmarked successfully",
     *   "data": {
     *     "id": 1,
     *     "user_id": 5,
     *     "creator_id": 42,
     *     "created_at": "2025-10-20T10:30:00.000000Z",
     *     "updated_at": "2025-10-20T10:30:00.000000Z"
     *   }
     * }
     * @response 400 {
     *   "success": false,
     *   "message": "Creator not found"
     * }
     * @response 409 {
     *   "success": false,
     *   "message": "Creator already bookmarked"
     * }
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'creator_uuid' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        // Find creator by UUID
        $creator = User::where('uuid', $request->creator_uuid)
            ->where('user_type', 'CREATOR')
            ->first();

        if (!$creator) {
            return response()->json([
                'success' => false,
                'message' => 'Creator not found',
            ], 400);
        }

        // Check if already bookmarked
        $existingBookmark = CreatorBookmark::where('user_id', $request->user()->id)
            ->where('creator_id', $creator->id)
            ->first();

        if ($existingBookmark) {
            return response()->json([
                'success' => false,
                'message' => 'Creator already bookmarked',
            ], 409);
        }

        // Create bookmark
        $bookmark = CreatorBookmark::create([
            'user_id'    => $request->user()->id,
            'creator_id' => $creator->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Creator bookmarked successfully',
            'data'    => $bookmark,
        ], 201);
    }

    /**
     * Remove bookmark.
     *
     * Remove a creator from the authenticated brand user's bookmarks.
     *
     * @urlParam creatorUuid string required The UUID of the creator to unbookmark. Example: abc-123-def-456
     *
     * @response 200 {
     *   "success": true,
     *   "message": "Bookmark removed successfully"
     * }
     * @response 404 {
     *   "success": false,
     *   "message": "Bookmark not found"
     * }
     */
    public function destroy(Request $request, string $creatorUuid): JsonResponse
    {
        // Find creator by UUID
        $creator = User::where('uuid', $creatorUuid)
            ->where('user_type', 'CREATOR')
            ->first();

        if (!$creator) {
            return response()->json([
                'success' => false,
                'message' => 'Creator not found',
            ], 404);
        }

        // Find and delete bookmark
        $bookmark = CreatorBookmark::where('user_id', $request->user()->id)
            ->where('creator_id', $creator->id)
            ->first();

        if (!$bookmark) {
            return response()->json([
                'success' => false,
                'message' => 'Bookmark not found',
            ], 404);
        }

        $bookmark->delete();

        return response()->json([
            'success' => true,
            'message' => 'Bookmark removed successfully',
        ]);
    }

    /**
     * Check if creator is bookmarked.
     *
     * Check if a specific creator is bookmarked by the authenticated brand user.
     *
     * @urlParam creatorUuid string required The UUID of the creator to check. Example: abc-123-def-456
     *
     * @response 200 {
     *   "success": true,
     *   "data": {
     *     "is_bookmarked": true
     *   }
     * }
     */
    public function check(Request $request, string $creatorUuid): JsonResponse
    {
        // Find creator by UUID
        $creator = User::where('uuid', $creatorUuid)
            ->where('user_type', 'CREATOR')
            ->first();

        if (!$creator) {
            return response()->json([
                'success' => true,
                'data'    => ['is_bookmarked' => false],
            ]);
        }

        // Check if bookmarked
        $isBookmarked = CreatorBookmark::where('user_id', $request->user()->id)
            ->where('creator_id', $creator->id)
            ->exists();

        return response()->json([
            'success' => true,
            'data'    => ['is_bookmarked' => $isBookmarked],
        ]);
    }
}
