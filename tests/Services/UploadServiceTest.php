<?php
declare(strict_types=1);

namespace Tests\Services;

use App\Core\HttpException;
use App\Services\UploadService;
use PHPUnit\Framework\TestCase;

final class UploadServiceTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/souk-upload-' . bin2hex(random_bytes(4));
        mkdir($this->dir);
    }

    private function fichier(string $content, string $name): array
    {
        $tmp = tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($tmp, $content);
        return ['name' => $name, 'tmp_name' => $tmp, 'size' => strlen($content), 'error' => UPLOAD_ERR_OK, 'type' => 'image/jpeg'];
    }

    private function png(): string
    {
        $im = imagecreatetruecolor(4, 4);
        ob_start(); imagepng($im); return (string) ob_get_clean();
    }

    public function test_accepts_real_png_with_random_name(): void
    {
        $name = (new UploadService($this->dir, false))->enregistrerImage($this->fichier($this->png(), 'photo.png'));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}\.png$/', $name);
        $this->assertFileExists($this->dir . '/' . $name);
    }

    public function test_rejects_php_disguised_as_jpg(): void
    {
        try {
            (new UploadService($this->dir, false))->enregistrerImage($this->fichier('<?php system($_GET["c"]); ?>', 'photo.jpg'));
            $this->fail('422 attendu');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->getStatus());
            $this->assertSame([], glob($this->dir . '/*'));
        }
    }

    public function test_rejects_files_over_2mb(): void
    {
        $file = $this->fichier($this->png(), 'big.png');
        $file['size'] = 2 * 1024 * 1024 + 1;
        $this->expectException(HttpException::class);
        (new UploadService($this->dir, false))->enregistrerImage($file);
    }

    public function test_rejects_upload_errors(): void
    {
        $file = $this->fichier('', 'x.png');
        $file['error'] = UPLOAD_ERR_INI_SIZE;
        $this->expectException(HttpException::class);
        (new UploadService($this->dir, false))->enregistrerImage($file);
    }
}
