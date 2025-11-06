<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseApiController;
use App\Services\FileUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group File Uploads
 *
 * APIs for uploading files (images, documents, videos) for creator portfolios, brand briefs, and collaboration deliverables.
 */
class UploadController extends BaseApiController
{
    private FileUploadService $fileUploadService;

    public function __construct(FileUploadService $fileUploadService)
    {
        $this->fileUploadService = $fileUploadService;
    }

    /**
     * Auto-detect upload context from authenticated user
     * Falls back to provided values if available.
     */
    private function determineUploadContext(Request $request): array
    {
        $user = $request->user();

        // Use provided values or auto-detect
        $userType = $request->input('user_type');
        $userId = $request->input('user_id');
        $category = $request->input('category');

        // Auto-detect user_type if not provided
        if (!$userType && $user) {
            $userType = strtolower($user->user_type ?? 'creator');
        }

        // Auto-detect user_id if not provided
        if (!$userId && $user) {
            if ($userType === 'creator') {
                $userId = (string) $user->id;
            } elseif ($userType === 'brand') {
                // For brands, use current organization ID
                $userId = (string) ($user->current_organization_id ?? $user->id);
            } else {
                $userId = (string) $user->id;
            }
        }

        // Default category to 'deliverables' if not provided
        if (!$category) {
            $category = 'deliverables';
        }

        return [
            'user_type' => $userType,
            'user_id'   => $userId,
            'category'  => $category,
        ];
    }

    /**
     * Upload image.
     *
     * Upload an image file for profile pictures, logos, or portfolio content samples.
     * Maximum file size: 5MB. Supported formats: JPG, PNG, WEBP, GIF.
     *
     * @bodyParam file file required Image file to upload. Example: profile.jpg
     * @bodyParam user_type string required User type: 'creator', 'brand', or 'collaboration'. Example: creator
     * @bodyParam user_id string required User ID or Organization ID. Example: 123
     * @bodyParam category string required File category: 'profile', 'portfolio', 'briefs', 'deliverables'. Example: profile
     *
     * @response 201 {
     *   "success": true,
     *   "message": "Image uploaded successfully",
     *   "data": {
     *     "path": "uploads/creators/123/profile/550e8400-e29b-41d4-a716-446655440000_1697812345_avatar.jpg",
     *     "url": "http://localhost:8000/storage/uploads/creators/123/profile/550e8400-e29b-41d4-a716-446655440000_1697812345_avatar.jpg",
     *     "filename": "550e8400-e29b-41d4-a716-446655440000_1697812345_avatar.jpg",
     *     "original_filename": "avatar.jpg",
     *     "size": 245678,
     *     "mime_type": "image/jpeg"
     *   }
     * }
     * @response 422 {
     *   "success": false,
     *   "message": "Image file size exceeds 5MB limit"
     * }
     */
    public function uploadImage(Request $request): JsonResponse
    {
        $request->validate([
            'file'      => 'required|file|mimes:jpg,jpeg,png,webp,gif|max:5120',
            'user_type' => 'nullable|string|in:creator,brand,collaboration',
            'user_id'   => 'nullable|string',
            'category'  => 'nullable|string|in:profile,portfolio,briefs,deliverables,documents',
        ]);

        try {
            $file = $request->file('file');

            // Auto-detect context from authenticated user
            $context = $this->determineUploadContext($request);

            $result = $this->fileUploadService->uploadImage(
                $file,
                $context['user_type'],
                $context['user_id'],
                $context['category']
            );

            return $this->createdResponse($result, 'Image uploaded successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }
    }

    /**
     * Upload document.
     *
     * Upload a document file for campaign briefs, contracts, or supporting materials.
     * Maximum file size: 10MB. Supported formats: PDF, DOC, DOCX, TXT.
     *
     * @bodyParam file file required Document file to upload. Example: campaign_brief.pdf
     * @bodyParam user_type string required User type: 'creator', 'brand', or 'collaboration'. Example: brand
     * @bodyParam user_id string required User ID or Organization ID. Example: 456
     * @bodyParam category string required File category: 'briefs', 'contracts', 'documents'. Example: briefs
     *
     * @response 201 {
     *   "success": true,
     *   "message": "Document uploaded successfully",
     *   "data": {
     *     "path": "uploads/brands/456/briefs/550e8400-e29b-41d4-a716-446655440000_1697812345_campaign_brief.pdf",
     *     "url": "http://localhost:8000/storage/uploads/brands/456/briefs/550e8400-e29b-41d4-a716-446655440000_1697812345_campaign_brief.pdf",
     *     "filename": "550e8400-e29b-41d4-a716-446655440000_1697812345_campaign_brief.pdf",
     *     "original_filename": "campaign_brief.pdf",
     *     "size": 856234,
     *     "mime_type": "application/pdf"
     *   }
     * }
     * @response 422 {
     *   "success": false,
     *   "message": "Invalid document type. Allowed: pdf, doc, docx, txt"
     * }
     */
    public function uploadDocument(Request $request): JsonResponse
    {
        $request->validate([
            'file'      => 'required|file|mimes:pdf,doc,docx,txt|max:10240',
            'user_type' => 'nullable|string|in:creator,brand,collaboration',
            'user_id'   => 'nullable|string',
            'category'  => 'nullable|string|in:briefs,contracts,documents,deliverables',
        ]);

        try {
            $file = $request->file('file');

            // Auto-detect context from authenticated user
            $context = $this->determineUploadContext($request);

            $result = $this->fileUploadService->uploadDocument(
                $file,
                $context['user_type'],
                $context['user_id'],
                $context['category']
            );

            return $this->createdResponse($result, 'Document uploaded successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }
    }

    /**
     * Upload video.
     *
     * Upload a video file for creator portfolios or collaboration deliverables.
     * Maximum file size: 100MB. Supported formats: MP4, MOV, AVI, WMV, FLV, WEBM.
     *
     * @bodyParam file file required Video file to upload. Example: portfolio_sample.mp4
     * @bodyParam user_type string required User type: 'creator', 'brand', or 'collaboration'. Example: creator
     * @bodyParam user_id string required User ID or Organization ID. Example: 123
     * @bodyParam category string required File category: 'portfolio', 'deliverables'. Example: portfolio
     *
     * @response 201 {
     *   "success": true,
     *   "message": "Video uploaded successfully",
     *   "data": {
     *     "path": "uploads/creators/123/portfolio/550e8400-e29b-41d4-a716-446655440000_1697812345_portfolio_sample.mp4",
     *     "url": "http://localhost:8000/storage/uploads/creators/123/portfolio/550e8400-e29b-41d4-a716-446655440000_1697812345_portfolio_sample.mp4",
     *     "filename": "550e8400-e29b-41d4-a716-446655440000_1697812345_portfolio_sample.mp4",
     *     "original_filename": "portfolio_sample.mp4",
     *     "size": 52428800,
     *     "mime_type": "video/mp4"
     *   }
     * }
     * @response 422 {
     *   "success": false,
     *   "message": "Video file size exceeds 100MB limit"
     * }
     */
    public function uploadVideo(Request $request): JsonResponse
    {
        $request->validate([
            'file'      => 'required|file|mimes:mp4,mov,avi,wmv,flv,webm|max:102400',
            'user_type' => 'nullable|string|in:creator,brand,collaboration',
            'user_id'   => 'nullable|string',
            'category'  => 'nullable|string|in:portfolio,deliverables',
        ]);

        try {
            $file = $request->file('file');

            // Auto-detect context from authenticated user
            $context = $this->determineUploadContext($request);

            $result = $this->fileUploadService->uploadVideo(
                $file,
                $context['user_type'],
                $context['user_id'],
                $context['category']
            );

            return $this->createdResponse($result, 'Video uploaded successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }
    }

    /**
     * Delete file.
     *
     * Delete a previously uploaded file by its path.
     *
     * @bodyParam path string required Relative path to the file (as returned from upload). Example: uploads/creators/123/profile/550e8400-e29b-41d4-a716-446655440000_1697812345_avatar.jpg
     *
     * @response 200 {
     *   "success": true,
     *   "message": "File deleted successfully",
     *   "data": null
     * }
     * @response 404 {
     *   "success": false,
     *   "message": "File not found"
     * }
     */
    public function deleteFile(Request $request): JsonResponse
    {
        $request->validate([
            'path' => 'required|string',
        ]);

        $path = $request->input('path');
        $deleted = $this->fileUploadService->deleteFile($path);

        if ($deleted) {
            return $this->successResponse(null, 'File deleted successfully');
        }

        return $this->notFoundResponse('File not found');
    }
}
