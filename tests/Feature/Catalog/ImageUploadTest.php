<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use App\Helpers\Media;
use App\Services\ImageUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ImageUploadTest extends TestCase
{
    private ImageUploadService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->service = app(ImageUploadService::class);
    }

    public function test_stores_image_with_random_name_and_thumbnail(): void
    {
        // The fake image is really a JPEG: the stored extension follows the sniffed type, not the client's name.
        $path = $this->service->store(UploadedFile::fake()->image('my photo.PNG', 800, 600), 'products');

        $this->assertMatchesRegularExpression('#^products/\d{4}/\d{2}/[0-9a-f-]{36}\.jpg$#', $path);
        $this->assertStringNotContainsString('photo', $path);
        Storage::disk('public')->assertExists($path);
        Storage::disk('public')->assertExists(Media::thumbPath($path));
    }

    public function test_thumbnail_is_scaled_down_and_large_images_are_capped(): void
    {
        $path = $this->service->store(UploadedFile::fake()->image('big.jpg', 3000, 1500), 'products');

        [$w] = getimagesizefromstring(Storage::disk('public')->get($path));
        [$tw] = getimagesizefromstring(Storage::disk('public')->get(Media::thumbPath($path)));

        $this->assertSame(2000, $w);
        $this->assertSame(400, $tw);
    }

    public function test_non_image_content_is_rejected_even_with_image_extension(): void
    {
        $file = UploadedFile::fake()->createWithContent('shell.jpg', '<?php system($_GET["c"]); ?>');

        $this->expectException(ValidationException::class);
        $this->service->store($file, 'products');
    }

    public function test_gif_is_not_an_accepted_type(): void
    {
        $file = UploadedFile::fake()->createWithContent('a.gif', base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'));

        $this->expectException(ValidationException::class);
        $this->service->store($file, 'products');
    }

    public function test_reencoding_strips_payload_appended_to_a_valid_image(): void
    {
        $real = UploadedFile::fake()->image('ok.png', 20, 20);
        $tainted = UploadedFile::fake()->createWithContent('ok.png', file_get_contents($real->getRealPath()).'<?php echo "pwned"; ?>');

        $path = $this->service->store($tainted, 'products');

        $this->assertStringNotContainsString('<?php', Storage::disk('public')->get($path));
    }

    public function test_delete_removes_image_and_thumbnail(): void
    {
        $path = $this->service->store(UploadedFile::fake()->image('a.jpg'), 'products');

        $this->service->delete($path);

        Storage::disk('public')->assertMissing($path);
        Storage::disk('public')->assertMissing(Media::thumbPath($path));
    }

    public function test_media_url_helpers(): void
    {
        $this->assertNull(Media::url(null));
        $this->assertSame('products/2026/09/thumb_x.jpg', Media::thumbPath('products/2026/09/x.jpg'));
        $this->assertStringEndsWith('products/x.jpg', Media::url('products/x.jpg'));
    }
}
