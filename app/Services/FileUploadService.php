<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * File Upload Service.
 *
 * Handles file uploads using Laravel Storage facade for future-proof cloud migration.
 *
 * **Storage Strategy**:
 * - Phase 1 (MVP): Local storage at `storage/app/public/uploads/{user_type}/{user_id}/{category}/`
 * - Phase 2 (Production): S3/Supabase - just change config/filesystems.php 'default' => 's3'
 *
 * **Folder Structure**:
 * - Creators: `uploads/creators/{user_id}/profile/`, `uploads/creators/{user_id}/portfolio/`
 * - Brands: `uploads/brands/{org_id}/profile/`, `uploads/brands/{org_id}/briefs/`
 * - Collaborations: `uploads/collaborations/{collab_id}/deliverables/`
 *
 * **Migration Path**: All code uses Storage facade, so changing filesystem driver is transparent.
 */
class FileUploadService
{
    /**
     * Maximum file sizes in KB.
     */
    private const MAX_IMAGE_SIZE = 5120; // 5MB

    private const MAX_DOCUMENT_SIZE = 10240; // 10MB

    private const MAX_VIDEO_SIZE = 102400; // 100MB

    /**
     * Allowed file types.
     */
    private const ALLOWED_IMAGE_TYPES = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    private const ALLOWED_DOCUMENT_TYPES = ['pdf', 'doc', 'docx', 'txt'];

    private const ALLOWED_VIDEO_TYPES = ['mp4', 'mov', 'avi', 'wmv', 'flv', 'webm'];

    /**
     * Upload an image file.
     *
     * @param UploadedFile $file     The uploaded file
     * @param string       $userType User type: 'creator', 'brand', 'collaboration'
     * @param int|string   $userId   User ID or Organization ID
     * @param string       $category File category: 'profile', 'portfolio', 'briefs', 'deliverables'
     *
     * @throws \InvalidArgumentException
     *
     * @return array{path: string, url: string, filename: string, size: int, mime_type: string}
     */
    public function uploadImage(UploadedFile $file, string $userType, int|string $userId, string $category): array
    {
        $this->validateImage($file);

        return $this->storeFile($file, $userType, $userId, $category, 'image');
    }

    /**
     * Upload a document file.
     *
     * @param UploadedFile $file     The uploaded file
     * @param string       $userType User type: 'creator', 'brand', 'collaboration'
     * @param int|string   $userId   User ID or Organization ID
     * @param string       $category File category: 'briefs', 'contracts', 'documents'
     *
     * @throws \InvalidArgumentException
     *
     * @return array{path: string, url: string, filename: string, size: int, mime_type: string}
     */
    public function uploadDocument(UploadedFile $file, string $userType, int|string $userId, string $category): array
    {
        $this->validateDocument($file);

        return $this->storeFile($file, $userType, $userId, $category, 'document');
    }

    /**
     * Upload a video file.
     *
     * @param UploadedFile $file     The uploaded file
     * @param string       $userType User type: 'creator', 'brand', 'collaboration'
     * @param int|string   $userId   User ID or Organization ID
     * @param string       $category File category: 'portfolio', 'deliverables'
     *
     * @throws \InvalidArgumentException
     *
     * @return array{path: string, url: string, filename: string, size: int, mime_type: string}
     */
    public function uploadVideo(UploadedFile $file, string $userType, int|string $userId, string $category): array
    {
        $this->validateVideo($file);

        return $this->storeFile($file, $userType, $userId, $category, 'video');
    }

    /**
     * Delete a file.
     *
     * @param string $path Relative path to the file (as stored in database)
     */
    public function deleteFile(string $path): bool
    {
        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->delete($path);
        }

        return false;
    }

    /**
     * Get public URL for a file.
     *
     * @param string $path Relative path to the file
     */
    public function getUrl(string $path): string
    {
        return Storage::disk('public')->url($path);
    }

    /**
     * Store file with organized folder structure.
     *
     * @param UploadedFile $file     The uploaded file
     * @param string       $userType User type: 'creators', 'brands', 'collaborations'
     * @param int|string   $userId   User ID or Organization ID
     * @param string       $category File category
     * @param string       $fileType File type for validation
     *
     * @return array{path: string, url: string, filename: string, size: int, mime_type: string}
     */
    private function storeFile(UploadedFile $file, string $userType, int|string $userId, string $category, string $fileType): array
    {
        // Normalize user type to plural for folder names
        $userTypeFolder = $this->normalizeUserType($userType);

        // Generate unique filename: UUID + timestamp + sanitized original name
        $extension = $file->getClientOriginalExtension();
        $originalName = $this->sanitizeFilename($file->getClientOriginalName());
        $uniqueFilename = Str::uuid() . '_' . time() . '_' . $originalName;

        // Build folder path: uploads/{user_type}/{user_id}/{category}/
        $folderPath = "uploads/{$userTypeFolder}/{$userId}/{$category}";

        // Store file using Storage facade (works with local, S3, or any driver)
        $path = Storage::disk('public')->putFileAs($folderPath, $file, $uniqueFilename);

        return [
            'path'              => $path, // Store this in database for future reference
            'url'               => Storage::disk('public')->url($path), // Public URL
            'filename'          => $uniqueFilename,
            'original_filename' => $file->getClientOriginalName(),
            'size'              => $file->getSize(),
            'mime_type'         => $file->getMimeType(),
        ];
    }

    /**
     * Validate image file.
     *
     * @throws \InvalidArgumentException
     */
    private function validateImage(UploadedFile $file): void
    {
        // Check file size
        if ($file->getSize() > self::MAX_IMAGE_SIZE * 1024) {
            throw new \InvalidArgumentException('Image file size exceeds ' . self::MAX_IMAGE_SIZE / 1024 . 'MB limit');
        }

        // Check file extension
        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, self::ALLOWED_IMAGE_TYPES)) {
            throw new \InvalidArgumentException('Invalid image type. Allowed: ' . implode(', ', self::ALLOWED_IMAGE_TYPES));
        }

        // Check mime type
        $mimeType = $file->getMimeType();
        if (!str_starts_with($mimeType, 'image/')) {
            throw new \InvalidArgumentException('File is not a valid image');
        }
    }

    /**
     * Validate document file.
     *
     * @throws \InvalidArgumentException
     */
    private function validateDocument(UploadedFile $file): void
    {
        // Check file size
        if ($file->getSize() > self::MAX_DOCUMENT_SIZE * 1024) {
            throw new \InvalidArgumentException('Document file size exceeds ' . self::MAX_DOCUMENT_SIZE / 1024 . 'MB limit');
        }

        // Check file extension
        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, self::ALLOWED_DOCUMENT_TYPES)) {
            throw new \InvalidArgumentException('Invalid document type. Allowed: ' . implode(', ', self::ALLOWED_DOCUMENT_TYPES));
        }
    }

    /**
     * Validate video file.
     *
     * @throws \InvalidArgumentException
     */
    private function validateVideo(UploadedFile $file): void
    {
        // Check file size
        if ($file->getSize() > self::MAX_VIDEO_SIZE * 1024) {
            throw new \InvalidArgumentException('Video file size exceeds ' . self::MAX_VIDEO_SIZE / 1024 . 'MB limit');
        }

        // Check file extension
        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, self::ALLOWED_VIDEO_TYPES)) {
            throw new \InvalidArgumentException('Invalid video type. Allowed: ' . implode(', ', self::ALLOWED_VIDEO_TYPES));
        }

        // Check mime type
        $mimeType = $file->getMimeType();
        if (!str_starts_with($mimeType, 'video/')) {
            throw new \InvalidArgumentException('File is not a valid video');
        }
    }

    /**
     * Normalize user type to plural folder name.
     */
    private function normalizeUserType(string $userType): string
    {
        return match (strtolower($userType)) {
            'creator'       => 'creators',
            'brand'         => 'brands',
            'collaboration' => 'collaborations',
            default         => throw new \InvalidArgumentException("Invalid user type: {$userType}"),
        };
    }

    /**
     * Sanitize filename by removing special characters.
     */
    private function sanitizeFilename(string $filename): string
    {
        // Remove extension
        $name = pathinfo($filename, PATHINFO_FILENAME);
        $extension = pathinfo($filename, PATHINFO_EXTENSION);

        // Replace spaces with underscores and remove special characters
        $sanitized = preg_replace('/[^a-zA-Z0-9_-]/', '_', $name);

        // Limit length to 50 characters
        $sanitized = Str::limit($sanitized, 50, '');

        return $sanitized . '.' . $extension;
    }
}
