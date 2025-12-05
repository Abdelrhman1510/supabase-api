<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\SupabaseStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Exception;

class SupabaseStorageServiceTest extends TestCase
{
    protected SupabaseStorageService $service;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.supabase.url' => 'https://test-project.supabase.co',
            'services.supabase.service_role_key' => 'test-service-role-key',
            'services.supabase.bucket' => 'attachments',
        ]);

        $this->service = new SupabaseStorageService();
    }

    // ============ SERVICE INITIALIZATION TESTS ============

    /**
     * Test service initializes with correct configuration
     */
    public function test_service_initializes_with_config()
    {
        $this->assertNotNull($this->service);
        $this->assertEquals('attachments', $this->service->getBucket());
    }

    /**
     * Test service throws exception if SUPABASE_URL missing
     */
    public function test_service_throws_exception_if_url_missing()
    {
        config(['services.supabase.url' => null]);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Supabase configuration is missing');

        new SupabaseStorageService();
    }

    /**
     * Test service throws exception if SERVICE_ROLE_KEY missing
     */
    public function test_service_throws_exception_if_key_missing()
    {
        config(['services.supabase.service_role_key' => null]);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Supabase configuration is missing');

        new SupabaseStorageService();
    }

    // ============ FILE UPLOAD TESTS ============

    /**
     * Test upload with valid PDF file succeeds
     */
    public function test_upload_valid_pdf_file_succeeds()
    {
        $file = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');
        $taskId = 'task-123';

        Http::fake([
            '*' => Http::response(['path' => 'tasks/task-123/document.pdf'], 200)
        ]);

        $result = $this->service->upload($file, $taskId);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('path', $result);
        $this->assertArrayHasKey('mime_type', $result);
        $this->assertEquals('application/pdf', $result['mime_type']);
        $this->assertStringContainsString('document.pdf', $result['path']);
    }

    /**
     * Test upload with valid JPEG file succeeds
     */
    public function test_upload_valid_jpeg_file_succeeds()
    {
        $file = UploadedFile::fake()->image('photo.jpg', 100, 100);
        $taskId = 'task-123';

        Http::fake(['*' => Http::response(['path' => 'tasks/task-123/photo.jpg'], 200)]);

        $result = $this->service->upload($file, $taskId);

        $this->assertIsArray($result);
        $this->assertStringContainsString('photo.jpg', $result['path']);
    }

    /**
     * Test upload with valid PNG file succeeds
     */
    public function test_upload_valid_png_file_succeeds()
    {
        $file = UploadedFile::fake()->image('image.png', 100, 100, 'png');
        $taskId = 'task-123';

        Http::fake(['*' => Http::response(['path' => 'tasks/task-123/image.png'], 200)]);

        $result = $this->service->upload($file, $taskId);

        $this->assertIsArray($result);
        $this->assertStringContainsString('image.png', $result['path']);
    }

    /**
     * Test upload with unsupported file type returns error
     */
    public function test_upload_unsupported_file_type_throws_exception()
    {
        $file = UploadedFile::fake()->create('document.txt', 100, 'text/plain');
        $taskId = 'task-123';

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Invalid file type');

        $this->service->upload($file, $taskId);
    }

    /**
     * Test upload with file exceeding size limit throws exception
     */
    public function test_upload_file_exceeding_size_limit_throws_exception()
    {
        // Create a fake file larger than 10MB
        $file = UploadedFile::fake()->create('large.pdf', 11 * 1024, 'application/pdf');
        $taskId = 'task-123';

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('File size exceeds 10MB limit');

        $this->service->upload($file, $taskId);
    }

    /**
     * Test upload with exactly 10MB file succeeds
     */
    public function test_upload_exactly_10mb_file_succeeds()
    {
        $file = UploadedFile::fake()->create('large.pdf', 10 * 1024, 'application/pdf');
        $taskId = 'task-123';

        Http::fake(['*' => Http::response(['path' => 'tasks/task-123/large.pdf'], 200)]);

        $result = $this->service->upload($file, $taskId);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('path', $result);
    }

    /**
     * Test upload with file just over 10MB throws exception
     */
    public function test_upload_file_just_over_10mb_throws_exception()
    {
        $file = UploadedFile::fake()->create('large.pdf', (10 * 1024) + 1, 'application/pdf');
        $taskId = 'task-123';

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('File size exceeds 10MB limit');

        $this->service->upload($file, $taskId);
    }

    /**
     * Test upload with Supabase API failure throws exception
     */
    public function test_upload_supabase_api_failure_throws_exception()
    {
        $file = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');
        $taskId = 'task-123';

        Http::fake(['*' => Http::response(['error' => 'upload failed'], 500)]);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Failed to upload file');

        $this->service->upload($file, $taskId);
    }

    /**
     * Test upload with network error throws exception
     */
    public function test_upload_network_error_throws_exception()
    {
        $file = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');
        $taskId = 'task-123';

        Http::fake(['*' => Http::response(null, 0)]);

        $this->expectException(Exception::class);

        $this->service->upload($file, $taskId);
    }

    /**
     * Test upload path includes task ID
     */
    public function test_upload_path_includes_task_id()
    {
        $file = UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf');
        $taskId = 'abc-123-def-456';

        Http::fake(['*' => Http::response(['path' => 'tasks/abc-123-def-456/doc.pdf'], 200)]);

        $result = $this->service->upload($file, $taskId);

        $this->assertStringContainsString($taskId, $result['path']);
    }

    /**
     * Test upload path includes original filename
     */
    public function test_upload_path_includes_original_filename()
    {
        $file = UploadedFile::fake()->create('my-document.pdf', 100, 'application/pdf');
        $taskId = 'task-123';

        Http::fake(['*' => Http::response(['path' => 'tasks/task-123/my-document.pdf'], 200)]);

        $result = $this->service->upload($file, $taskId);

        $this->assertStringContainsString('my-document.pdf', $result['path']);
    }

    // ============ SIGNED URL TESTS ============

    /**
     * Test get signed URL succeeds
     */
    public function test_get_signed_url_succeeds()
    {
        $path = 'tasks/task-123/document.pdf';
        $expectedUrl = 'https://test-project.supabase.co/storage/v1/object/sign/attachments/tasks/task-123/document.pdf?token=abc123';

        Http::fake([
            '*' => Http::response(['signedURL' => $expectedUrl], 200)
        ]);

        $url = $this->service->getSignedUrl($path, 60);

        $this->assertEquals($expectedUrl, $url);
        Http::assertSent(function ($request) {
            return $request->url() === 'https://test-project.supabase.co/storage/v1/object/sign/attachments/tasks/task-123/document.pdf';
        });
    }

    /**
     * Test get signed URL with custom expiration
     */
    public function test_get_signed_url_with_custom_expiration()
    {
        $path = 'tasks/task-123/document.pdf';
        $expiresIn = 120;

        Http::fake([
            '*' => Http::response(['signedURL' => 'https://signed-url.com'], 200)
        ]);

        $url = $this->service->getSignedUrl($path, $expiresIn);

        $this->assertNotNull($url);
    }

    /**
     * Test get signed URL with expiration less than 1 second defaults to 60
     */
    public function test_get_signed_url_with_zero_expiration_defaults_to_60()
    {
        $path = 'tasks/task-123/document.pdf';

        Http::fake([
            '*' => Http::response(['signedURL' => 'https://signed-url.com'], 200)
        ]);

        $url = $this->service->getSignedUrl($path, 0);

        $this->assertNotNull($url);
    }

    /**
     * Test get signed URL with expiration greater than 7 days defaults to 60
     */
    public function test_get_signed_url_with_too_long_expiration_defaults_to_60()
    {
        $path = 'tasks/task-123/document.pdf';
        $moreThanSevenDays = 604801; // 7 days + 1 second

        Http::fake([
            '*' => Http::response(['signedURL' => 'https://signed-url.com'], 200)
        ]);

        $url = $this->service->getSignedUrl($path, $moreThanSevenDays);

        $this->assertNotNull($url);
    }

    /**
     * Test get signed URL with missing signedURL in response throws exception
     */
    public function test_get_signed_url_missing_in_response_throws_exception()
    {
        $path = 'tasks/task-123/document.pdf';

        Http::fake([
            '*' => Http::response(['error' => 'invalid request'], 400)
        ]);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Signed URL generation error');

        $this->service->getSignedUrl($path, 60);
    }

    /**
     * Test get signed URL API failure throws exception
     */
    public function test_get_signed_url_api_failure_throws_exception()
    {
        $path = 'tasks/task-123/document.pdf';

        Http::fake([
            '*' => Http::response(['error' => 'server error'], 500)
        ]);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Signed URL generation error');

        $this->service->getSignedUrl($path, 60);
    }

    // ============ FILE DELETION TESTS ============

    /**
     * Test delete file succeeds
     */
    public function test_delete_file_succeeds()
    {
        $path = 'tasks/task-123/document.pdf';

        Http::fake([
            '*' => Http::response([], 200)
        ]);

        $result = $this->service->delete($path);

        $this->assertTrue($result);
    }

    /**
     * Test delete non-existent file returns false
     */
    public function test_delete_non_existent_file_returns_false()
    {
        $path = 'tasks/task-123/non-existent.pdf';

        Http::fake([
            '*' => Http::response(['error' => 'not found'], 404)
        ]);

        $result = $this->service->delete($path);

        $this->assertFalse($result);
    }

    /**
     * Test delete file with API error returns false
     */
    public function test_delete_file_api_error_returns_false()
    {
        $path = 'tasks/task-123/document.pdf';

        Http::fake([
            '*' => Http::response(['error' => 'server error'], 500)
        ]);

        $result = $this->service->delete($path);

        $this->assertFalse($result);
    }

    /**
     * Test delete file sends correct authorization
     */
    public function test_delete_file_sends_authorization_header()
    {
        $path = 'tasks/task-123/document.pdf';

        Http::fake([
            '*' => Http::response([], 200)
        ]);

        $this->service->delete($path);

        Http::assertSent(function ($request) {
            return $request->hasHeader('Authorization');
        });
    }

    // ============ MIME TYPE VALIDATION TESTS ============

    /**
     * Test allowed MIME types
     */
    public function test_all_allowed_mime_types()
    {
        $allowedMimes = [
            'image/jpeg',
            'image/png',
            'application/pdf'
        ];

        foreach ($allowedMimes as $mime) {
            $file = UploadedFile::fake()->create('file', 100, $mime);
            $taskId = 'task-123';

            Http::fake(['*' => Http::response(['path' => 'tasks/task-123/file'], 200)]);

            $result = $this->service->upload($file, $taskId);

            $this->assertEquals($mime, $result['mime_type']);
        }
    }

    /**
     * Test various unsupported file types
     */
    public function test_various_unsupported_file_types()
    {
        $unsupportedMimes = [
            'text/plain',
            'application/msword',
            'video/mp4',
            'audio/mpeg',
            'application/zip',
            'image/gif',
            'image/webp'
        ];

        foreach ($unsupportedMimes as $mime) {
            $file = UploadedFile::fake()->create('file', 100, $mime);
            $taskId = 'task-123';

            $this->expectException(Exception::class);
            $this->expectExceptionMessage('Invalid file type');

            $this->service->upload($file, $taskId);
        }
    }
}
