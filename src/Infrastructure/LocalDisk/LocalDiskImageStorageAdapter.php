<?php
declare(strict_types=1);

namespace App\Infrastructure\LocalDisk;

use App\UseCase\Port\ImageStoragePort;
use Cake\Http\StreamFactory;
use Psr\Http\Message\StreamInterface;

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
        $target = $this->root . $key;
        if (!is_dir(dirname($target))) {
            mkdir(dirname($target), 0775, true);
        }
        copy($sourcePath, $target);
    }

    /**
     * @inheritDoc
     */
    public function delete(string $key): void
    {
    }

    /**
     * @inheritDoc
     */
    public function open(string $key): ?StreamInterface
    {
        $path = $this->root . $key;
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
    }
}
