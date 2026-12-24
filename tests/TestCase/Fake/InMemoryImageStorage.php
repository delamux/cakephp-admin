<?php
declare(strict_types=1);

namespace App\Test\TestCase\Fake;

use App\UseCase\Port\ImageStorageFailed;
use App\UseCase\Port\ImageStoragePort;
use Cake\Http\StreamFactory;
use Psr\Http\Message\StreamInterface;
use RuntimeException;

/**
 * ImageStoragePort fake: keeps the images in memory, and can refuse to store or to delete folders.
 */
final class InMemoryImageStorage implements ImageStoragePort
{
    /**
     * @var array<string, string> Key => contents.
     */
    public array $files = [];

    public bool $failOnStore = false;

    public bool $failOnDeleteFolder = false;

    public function store(string $sourcePath, string $key): void
    {
        if ($this->failOnStore) {
            throw new ImageStorageFailed('Refused by the test.');
        }
        $this->files[$key] = (string)file_get_contents($sourcePath);
    }

    public function delete(string $key): void
    {
        unset($this->files[$key]);
    }

    public function open(string $key): ?StreamInterface
    {
        return isset($this->files[$key]) ? (new StreamFactory())->createStream($this->files[$key]) : null;
    }

    public function deleteFolder(string $prefix): void
    {
        if ($this->failOnDeleteFolder) {
            throw new RuntimeException('Disk refused by the test.');
        }
        foreach (array_keys($this->files) as $key) {
            if (str_starts_with($key, $prefix)) {
                unset($this->files[$key]);
            }
        }
    }
}
