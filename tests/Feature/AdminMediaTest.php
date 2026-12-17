<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminMediaTest extends TestCase
{
    use RefreshDatabase;

    private function pngBytes(int $width = 900, int $height = 600): string
    {
        $image = imagecreatetruecolor($width, $height);
        $background = imagecolorallocate($image, 30, 80, 160);
        $accent = imagecolorallocate($image, 194, 65, 12);
        imagefilledrectangle($image, 0, 0, $width, $height, $background);
        imagefilledellipse($image, (int) ($width / 2), (int) ($height / 2), 320, 320, $accent);

        ob_start();
        imagepng($image);
        $bytes = (string) ob_get_clean();
        imagedestroy($image);

        return $bytes;
    }

    public function test_editor_can_upload_image_and_get_two_sizes(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->createWithContent('封面 图.png', $this->pngBytes());

        $response = $this->actingAs($this->editor())->postJson(route('admin.media.store'), ['file' => $file]);

        $response->assertOk()->assertJson(['ok' => true]);

        $path = $response->json('path');
        $thumb = $response->json('thumb');

        $this->assertStringStartsWith('articles/', $path);
        $this->assertStringEndsWith('.webp', $path);
        $this->assertStringEndsWith('_thumb.webp', $thumb);

        Storage::disk('public')->assertExists($path);
        Storage::disk('public')->assertExists($thumb);

        // 缩略图一定比大图小
        $this->assertLessThan(
            Storage::disk('public')->size($path),
            Storage::disk('public')->size($thumb)
        );
    }

    public function test_upload_rejects_non_image_payload(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->create('shell.php', 10, 'application/x-php');

        $this->actingAs($this->editor())
            ->postJson(route('admin.media.store'), ['file' => $file])
            ->assertStatus(422);
    }

    public function test_upload_strips_embedded_php_from_polyglot_file(): void
    {
        Storage::fake('public');

        // 图片尾部拼接 php 代码：既能当图，也能被当脚本解析的经典 polyglot
        $payload = $this->pngBytes().'<?php phpinfo(); ?>';
        $file = UploadedFile::fake()->createWithContent('evil.png', $payload);

        $response = $this->actingAs($this->editor())->postJson(route('admin.media.store'), ['file' => $file]);
        $response->assertOk();

        $stored = Storage::disk('public')->get($response->json('path'));

        $this->assertStringNotContainsString('<?php', $stored);
        $this->assertStringNotContainsString('phpinfo', $stored);
    }

    public function test_guests_cannot_upload(): void
    {
        Storage::fake('public');

        $this->postJson(route('admin.media.store'), [
            'file' => UploadedFile::fake()->createWithContent('a.png', $this->pngBytes()),
        ])->assertStatus(401);
    }
}
