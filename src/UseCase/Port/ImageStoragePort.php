<?php
declare(strict_types=1);

namespace App\UseCase\Port;

use Psr\Http\Message\StreamInterface;

/**
 * Where uploaded images are kept (private storage). Keys are paths relative to the storage root,
 * built by App\Domain\Storage\StorageKey (`<table>/<id>/<field>/<uuid>.<ext>`).
 */
interface ImageStoragePort
{
    /**
     * Stores the image at `$sourcePath` under `$key`, replacing nothing else.
     *
     * @param string $sourcePath Local file to store.
     * @param string $key Destination key.
     * @return void
     * @throws \App\UseCase\Port\ImageStorageFailed When the storage rejects the file.
     */
    public function store(string $sourcePath, string $key): void;

    /**
     * Deletes the image under `$key`; nothing happens when there is none.
     *
     * @param string $key Key.
     * @return void
     */
    public function delete(string $key): void;

    /**
     * @param string $key Key.
     * @return \Psr\Http\Message\StreamInterface|null The image, null when there is none.
     */
    public function open(string $key): ?StreamInterface;

    /**
     * Deletes every image under `$prefix` (a record's folder), and the folder itself.
     *
     * @param string $prefix Folder key, with trailing separator.
     * @return void
     */
    public function deleteFolder(string $prefix): void;
}
