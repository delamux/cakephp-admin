<?php
declare(strict_types=1);

namespace App\Test\TestCase\Infrastructure\LocalDisk;

use App\Infrastructure\LocalDisk\LocalDiskImageStorageAdapter;
use App\UseCase\Port\ImageStorageFailed;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class LocalDiskImageStorageAdapterTest extends TestCase
{
    private string $root;

    private string $source;

    private LocalDiskImageStorageAdapter $storage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = sys_get_temp_dir() . DS . 'storage-' . bin2hex(random_bytes(6)) . DS;
        $this->source = (string)tempnam(sys_get_temp_dir(), 'img');
        file_put_contents($this->source, 'image bytes');
        $this->storage = new LocalDiskImageStorageAdapter($this->root);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->root)) {
            $entries = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($this->root, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST,
            );
            foreach ($entries as $entry) {
                $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
            }
            rmdir($this->root);
        }
        if (is_file($this->source)) {
            unlink($this->source);
        }
        parent::tearDown();
    }

    public function testStoresTheFileUnderItsKeyCreatingFolders(): void
    {
        $this->storage->store($this->source, 'users' . DS . '1' . DS . 'photo' . DS . 'a.webp');

        $this->assertSame('image bytes', file_get_contents($this->root . 'users' . DS . '1' . DS . 'photo' . DS . 'a.webp'));
        $this->assertFileExists($this->source, 'The source is copied, not moved');
    }

    public function testOpensAStoredFile(): void
    {
        $this->storage->store($this->source, 'users' . DS . '1' . DS . 'a.webp');

        $stream = $this->storage->open('users' . DS . '1' . DS . 'a.webp');

        $this->assertSame('image bytes', (string)$stream);
    }

    public function testOpeningAMissingFileGivesNothing(): void
    {
        $this->assertNull($this->storage->open('users' . DS . '1' . DS . 'missing.webp'));
    }

    public function testDeletesAFileAndIgnoresAMissingOne(): void
    {
        $key = 'users' . DS . '1' . DS . 'a.webp';
        $this->storage->store($this->source, $key);

        $this->storage->delete($key);
        $this->storage->delete($key);

        $this->assertFileDoesNotExist($this->root . $key);
    }

    public function testDeletesARecordsWholeFolder(): void
    {
        $this->storage->store($this->source, 'users' . DS . '1' . DS . 'photo' . DS . 'a.webp');
        $this->storage->store($this->source, 'users' . DS . '1' . DS . 'cv' . DS . 'b.pdf');
        $this->storage->store($this->source, 'users' . DS . '2' . DS . 'photo' . DS . 'c.webp');

        $this->storage->deleteFolder('users' . DS . '1' . DS);
        $this->storage->deleteFolder('users' . DS . '9' . DS);

        $this->assertDirectoryDoesNotExist($this->root . 'users' . DS . '1');
        $this->assertFileExists($this->root . 'users' . DS . '2' . DS . 'photo' . DS . 'c.webp');
    }

    public function testRefusesKeysThatLeaveTheRoot(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->storage->open('users' . DS . '..' . DS . '..' . DS . 'etc' . DS . 'passwd');
    }

    public function testAFileThatCannotBeCopiedIsAStorageFailure(): void
    {
        $this->expectException(ImageStorageFailed::class);

        $this->storage->store($this->source . '.missing', 'users' . DS . '1' . DS . 'a.webp');
    }
}
