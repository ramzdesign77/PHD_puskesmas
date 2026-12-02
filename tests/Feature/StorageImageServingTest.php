<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StorageImageServingTest extends TestCase
{
    public function test_returns_public_storage_file_when_it_exists(): void
    {
        $path = 'test-folder/sample.png';
        $fullPath = storage_path('app/public/'.$path);
        File::ensureDirectoryExists(dirname($fullPath));
        file_put_contents($fullPath, 'sample-image-content');

        try {
            $response = $this->get('/storage/'.$path);

            $response->assertOk()
                ->assertHeader('Cache-Control', 'max-age=86400, public');
        } finally {
            File::delete($fullPath);
            File::deleteDirectory(dirname($fullPath));
        }
    }

    public function test_returns_404_when_public_storage_file_does_not_exist(): void
    {
        $this->get('/storage/test-folder/missing.png')->assertNotFound();
    }

    public function test_forbids_path_traversal_requests(): void
    {
        $this->get('/storage/%2E%2E/.env')->assertForbidden();
    }

    public function test_education_image_endpoint_serves_files_from_the_educations_subfolder(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('educations/article-image.png', 'education-image');

        $this->get('/api/v1/educations/image/educations/article-image.png')
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', '*');
    }

    public function test_education_image_endpoint_forbids_path_traversal(): void
    {
        $this->get('/api/v1/educations/image/educations/%2E%2E/.env')->assertForbidden();
    }

    public function test_education_image_route_does_not_serve_files_outside_education_folder(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('laporan/private.png', 'private-report-image');

        $this->get('/api/get-image/..%2Flaporan%2Fprivate.png')
            ->assertNotFound();
    }
}
