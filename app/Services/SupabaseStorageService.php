<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Exception;

/**
 * Service for handling file operations with Supabase Storage
 * Handles upload, retrieval of signed URLs, and deletion
 */
class SupabaseStorageService
{
    private string $supabaseUrl;
    private string $serviceRoleKey;
    private string $bucket;

    public function __construct()
    {
        $this->supabaseUrl = config('services.supabase.url');
        $this->serviceRoleKey = config('services.supabase.service_role_key');
        $this->bucket = config('services.supabase.bucket', 'attachments');

        if (!$this->supabaseUrl || !$this->serviceRoleKey) {
            throw new Exception('Supabase configuration is missing');
        }
    }

    /**
     * Upload a file to Supabase Storage
     *
     * @param UploadedFile $file The file to upload
     * @param string $taskId The task ID for organizing files
     * @return array Returns ['path' => string, 'mime_type' => string]
     * @throws Exception
     */
    public function upload(UploadedFile $file, string $taskId): array
    {
        try {
            // Validate file
            $this->validateFile($file);

            // Generate upload path
            $originalName = $file->getClientOriginalName();
            $path = "tasks/{$taskId}/{$originalName}";

            // Read file contents
            $fileContents = file_get_contents($file->getRealPath());

            // Upload to Supabase Storage
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->serviceRoleKey}",
                'Content-Type' => $file->getMimeType(),
            ])->post(
                "{$this->supabaseUrl}/storage/v1/object/{$this->bucket}/{$path}",
                $fileContents
            );

            if (!$response->successful()) {
                \Log::error('Supabase upload failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                throw new Exception('Failed to upload file to Supabase');
            }

            return [
                'path' => $path,
                'mime_type' => $file->getMimeType(),
            ];
        } catch (Exception $e) {
            throw new Exception('File upload error: ' . $e->getMessage());
        }
    }

    /**
     * Get a signed URL for a file in Supabase Storage
     *
     * @param string $path The file path in storage
     * @param int $expiresIn Expiration time in seconds (default: 60)
     * @return string The signed URL
     * @throws Exception
     */
    public function getSignedUrl(string $path, int $expiresIn = 60): string
    {
        try {
            if ($expiresIn < 1 || $expiresIn > 604800) {
                // Validate range: 1 second to 7 days
                $expiresIn = 60;
            }

            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->serviceRoleKey}",
            ])->post(
                "{$this->supabaseUrl}/storage/v1/object/sign/{$this->bucket}/{$path}",
                ['expiresIn' => $expiresIn]
            );

            if (!$response->successful()) {
                throw new Exception('Failed to generate signed URL');
            }

            $data = $response->json();

            if (!isset($data['signedURL'])) {
                throw new Exception('Signed URL not returned from Supabase');
            }

            return $data['signedURL'];
        } catch (Exception $e) {
            throw new Exception('Signed URL generation error: ' . $e->getMessage());
        }
    }

    /**
     * Get a signed URL for uploading a file directly to Supabase Storage (frontend upload)
     * Frontend can PUT the file to this URL without needing a backend call
     *
     * @param string $path The file path in storage
     * @param int $expiresIn Expiration time in seconds (default: 3600)
     * @return string The signed upload URL
     * @throws Exception
     */
    public function getSignedUploadUrl(string $path, int $expiresIn = 3600): string
    {
        try {
            if ($expiresIn < 1 || $expiresIn > 604800) {
                // Validate range: 1 second to 7 days
                $expiresIn = 3600;
            }

            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->serviceRoleKey}",
            ])->post(
                "{$this->supabaseUrl}/storage/v1/object/upload/sign/{$this->bucket}/{$path}",
                ['expiresIn' => $expiresIn]
            );

            if (!$response->successful()) {
                throw new Exception('Failed to generate signed upload URL');
            }

            $data = $response->json();

            if (!isset($data['url'])) {
                throw new Exception('Signed upload URL not returned from Supabase');
            }

            return "{$this->supabaseUrl}{$data['url']}";
        } catch (Exception $e) {
            throw new Exception('Signed upload URL generation error: ' . $e->getMessage());
        }
    }

    /**
     * Delete a file from Supabase Storage
     *
     * @param string $path The file path to delete
     * @return bool True if successful
     * @throws Exception
     */
    public function delete(string $path): bool
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->serviceRoleKey}",
            ])->delete(
                "{$this->supabaseUrl}/storage/v1/object/{$this->bucket}/{$path}"
            );

            if (!$response->successful()) {
                \Log::warning('Supabase delete failed', [
                    'status' => $response->status(),
                    'path' => $path,
                ]);
            }

            return $response->successful();
        } catch (Exception $e) {
            throw new Exception('File deletion error: ' . $e->getMessage());
        }
    }

    /**
     * Validate uploaded file
     *
     * @param UploadedFile $file
     * @throws Exception
     */
    private function validateFile(UploadedFile $file): void
    {
        $allowedMimes = ['image/jpeg', 'image/png', 'application/pdf'];
        $maxSize = 10 * 1024 * 1024; // 10MB

        // Check MIME type
        if (!in_array($file->getMimeType(), $allowedMimes)) {
            throw new Exception(
                'Invalid file type. Allowed types: JPEG, PNG, PDF'
            );
        }

        // Check file size
        if ($file->getSize() > $maxSize) {
            throw new Exception(
                'File size exceeds 10MB limit'
            );
        }
    }

    /**
     * Get bucket name
     */
    public function getBucket(): string
    {
        return $this->bucket;
    }
}
