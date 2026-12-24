<?php
declare(strict_types=1);

namespace App\Test\TestCase\Domain\Storage;

use App\Domain\Storage\StorageKey;
use PHPUnit\Framework\TestCase;

final class StorageKeyTest extends TestCase
{
    private const ID = '0b6f6a4e-0000-4000-8000-000000000001';

    public function testANewFileLivesUnderTableIdAndFieldWithAGeneratedName(): void
    {
        $key = StorageKey::newFile('users', self::ID, 'photo', 'webp');

        $this->assertSame('users' . DS . self::ID . DS . 'photo' . DS, $key->dir);
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}\.webp$/', $key->file);
        $this->assertSame($key->dir . $key->file, $key->path());
    }

    public function testEveryNewFileGetsItsOwnName(): void
    {
        $first = StorageKey::newFile('users', self::ID, 'photo', 'webp');
        $second = StorageKey::newFile('users', self::ID, 'photo', 'webp');

        $this->assertNotSame($first->file, $second->file);
    }
}
