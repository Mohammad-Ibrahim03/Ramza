<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
use ZipArchive;

class UploadPolicyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['marketplace.clamscan' => null]);
        Route::middleware('web')->post('/policy-check', fn () => response()->noContent());
    }

    public function test_raster_headers_must_match_the_requested_format(): void
    {
        $this->postJson('/policy-check', ['image' => UploadedFile::fake()->createWithContent('photo.png', 'sample')])
            ->assertUnprocessable();
        $this->postJson('/policy-check', ['image' => UploadedFile::fake()->image('photo.jpg', 40, 40)])
            ->assertNoContent();
    }

    public function test_zip_policy_checks_nested_uploads_without_extracting(): void
    {
        foreach (['assets/notes.txt' => 204, 'other.zip' => 422, 'unknown.xyz' => 422, '../notes.txt' => 422] as $entry => $status) {
            $path = tempnam(sys_get_temp_dir(), 'zip');
            try {
                $zip = new ZipArchive;
                $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
                $zip->addFromString($entry, 'sample');
                $zip->close();
                $this->postJson('/policy-check', ['files' => [new UploadedFile($path, 'project.zip', test: true)]])
                    ->assertStatus($status);
            } finally {
                unlink($path);
            }
        }
    }

    public function test_production_upload_requires_scanner(): void
    {
        $this->app['env'] = 'production';
        $this->withSession(['_token' => 'test-csrf'])->postJson('/policy-check', [
            '_token' => 'test-csrf', 'cv' => UploadedFile::fake()->create('sample.pdf'),
        ])->assertStatus(503);
    }
}
