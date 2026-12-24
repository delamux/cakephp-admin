<?php
declare(strict_types=1);

namespace App\Test\TestCase;

use Laminas\Diactoros\UploadedFile;

/**
 * Uploaded files as the browser sends them, backed by temporary files removed in tearDown
 * (call deleteUploads()).
 */
trait ImageUploadTrait
{
    /**
     * @var list<string>
     */
    private array $uploadFiles = [];

    /**
     * A real image file of the given type and size.
     */
    private function upload(string $type = 'jpeg', int $width = 600, int $height = 400): UploadedFile
    {
        $path = (string)tempnam(sys_get_temp_dir(), 'photo');
        $this->uploadFiles[] = $path;
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, (int)imagecolorallocate($image, 200, 30, 30));
        match ($type) {
            'jpeg' => imagejpeg($image, $path),
            'png' => imagepng($image, $path),
            'gif' => imagegif($image, $path),
            'webp' => imagewebp($image, $path),
        };

        return new UploadedFile($path, (int)filesize($path), UPLOAD_ERR_OK, 'Mi foto DNI.' . $type, 'image/' . $type);
    }

    /**
     * A PNG whose header is intact (it passes the type and size checks) but whose image data is cut off.
     */
    private function truncatedPng(): UploadedFile
    {
        $whole = $this->upload('png', 300, 300);
        $contents = substr((string)file_get_contents((string)$whole->getStream()->getMetadata('uri')), 0, 120);

        return $this->fileUpload($contents, 'cut.png', 'image/png');
    }

    private function fileUpload(string $contents, string $clientName, string $mime): UploadedFile
    {
        $path = (string)tempnam(sys_get_temp_dir(), 'photo');
        $this->uploadFiles[] = $path;
        file_put_contents($path, $contents);

        return new UploadedFile($path, strlen($contents), UPLOAD_ERR_OK, $clientName, $mime);
    }

    private function deleteUploads(): void
    {
        foreach ($this->uploadFiles as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        $this->uploadFiles = [];
    }
}
