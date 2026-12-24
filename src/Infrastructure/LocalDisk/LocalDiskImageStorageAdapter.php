<?php
declare(strict_types=1);

namespace App\Infrastructure\LocalDisk;

use App\UseCase\Port\ImageStorageFailed;
use App\UseCase\Port\ImageStoragePort;
use Cake\Http\StreamFactory;
use FilesystemIterator;
use InvalidArgumentException;
use Psr\Http\Message\StreamInterface;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Images on the local disk, under a private root outside webroot (`Uploads.path`, a persistent
 * volume in production).
 */
final class LocalDiskImageStorageAdapter implements ImageStoragePort
{
    private string $root;

    /**
     * @param string $root Storage root.
     */
    public function __construct(string $root)
    {
        $this->root = rtrim($root, '/\\') . DS;
    }

    /**
     * @inheritDoc
     */
    public function store(string $sourcePath, string $key): void
    {
        $target = $this->path($key);
        $dir = dirname($target);
        // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged -- a failure becomes ImageStorageFailed
        if (!is_readable($sourcePath) || (!@mkdir($dir, 0775, true) && !is_dir($dir)) || !@copy($sourcePath, $target)) {
            $reason = error_get_last()['message'] ?? 'unreadable source';
            throw new ImageStorageFailed(sprintf('Could not store "%s": %s', $key, $reason));
        }
    }

    /**
     * @inheritDoc
     */
    public function delete(string $key): void
    {
        $path = $this->path($key);
        if (is_file($path)) {
            unlink($path);
        }
    }

    /**
     * @inheritDoc
     */
    public function open(string $key): ?StreamInterface
    {
        $path = $this->path($key);
        if (!is_file($path)) {
            return null;
        }

        return (new StreamFactory())->createStreamFromFile($path, 'rb');
    }

    /**
     * @inheritDoc
     */
    public function deleteFolder(string $prefix): void
    {
        $dir = rtrim($this->path($prefix), '/\\');
        if ($dir . DS === $this->root || !is_dir($dir)) {
            return;
        }
        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($items as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($dir);
    }

    /**
     * @param string $key Key relative to the root.
     * @return string Absolute path.
     * @throws \InvalidArgumentException When the key could leave the root.
     */
    private function path(string $key): string
    {
        if ($key === '' || str_contains($key, '..')) {
            throw new InvalidArgumentException(sprintf('Unsafe storage key "%s".', $key));
        }

        return $this->root . ltrim($key, '/\\');
    }
}
