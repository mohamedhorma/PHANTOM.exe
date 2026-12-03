<?php

namespace Tests\Feature\Engine;

use App\Enums\MediaType;
use App\Services\MediaLibrary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MediaLibraryTest extends TestCase
{
    use RefreshDatabase;

    public function test_images_are_stored_with_dimensions(): void
    {
        Storage::fake('public');

        $media = app(MediaLibrary::class)->store(UploadedFile::fake()->image('photo.jpg', 640, 480));

        $this->assertSame(MediaType::Image, $media->type);
        $this->assertSame([640, 480], [$media->width, $media->height]);
        Storage::disk('public')->assertExists($media->path);
        $this->assertNotNull($media->url());
    }

    public function test_type_comes_from_file_content_not_the_name(): void
    {
        Storage::fake('public');

        // A text file renamed to .png is not an image. Laravel's fake uploads guess
        // the MIME type from the name, so use a real file to exercise detection.
        $path = tempnam(sys_get_temp_dir(), 'upl');
        file_put_contents($path, 'just text, not an image');
        $file = new UploadedFile($path, 'fake.png', 'image/png', null, true);

        $this->expectException(ValidationException::class);

        app(MediaLibrary::class)->store($file, allowed: [MediaType::Image]);
    }

    public function test_size_limit_per_type(): void
    {
        Storage::fake('public');
        config(['engine.media.types.image.max_kb' => 10]);

        $this->expectException(ValidationException::class);

        app(MediaLibrary::class)->store(UploadedFile::fake()->image('big.png', 2000, 2000)->size(50));
    }

    public function test_glb_models_need_the_right_extension(): void
    {
        $library = app(MediaLibrary::class);

        $this->assertSame(MediaType::Model, $library->detectType('application/octet-stream', 'glb'));
        $this->assertNull($library->detectType('application/octet-stream', 'exe'));
    }
}
