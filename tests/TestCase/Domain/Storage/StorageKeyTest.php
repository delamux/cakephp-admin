<?php
declare(strict_types=1);

namespace App\Test\TestCase\Domain\Storage;

use App\Domain\Storage\StorageKey;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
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

    /**
     * @return array<string, array{string, string}>
     */
    public static function unsafeSegments(): array
    {
        return [
            'parent in table' => ['..', self::ID],
            'slash in id' => ['users', '1/../2'],
            'backslash in id' => ['users', '1\\2'],
            'empty id' => ['users', ''],
        ];
    }

    #[DataProvider('unsafeSegments')]
    public function testRefusesUnsafeTableOrId(string $table, string $id): void
    {
        $this->expectException(InvalidArgumentException::class);

        StorageKey::newFile($table, $id, 'photo', 'webp');
    }

    public static function unsafeExtensions(): array
    {
        return ['parent' => ['../x'], 'slash' => ['a/b'], 'empty' => [''], 'dotted' => ['tar.gz']];
    }

    #[DataProvider('unsafeExtensions')]
    public function testRefusesAnExtensionThatIsNotPlainLettersOrDigits(string $extension): void
    {
        $this->expectException(InvalidArgumentException::class);

        StorageKey::newFile('users', self::ID, 'photo', $extension);
    }

    public function testRebuildsAKeyFromWhatTheRecordStores(): void
    {
        $dir = 'users' . DS . self::ID . DS . 'photo' . DS;

        $key = StorageKey::fromStored($dir, 'a.webp');

        $this->assertSame($dir . 'a.webp', $key?->path());
    }

    public function testNothingStoredOrATraversalIsNoKey(): void
    {
        $this->assertNull(StorageKey::fromStored(null, 'a.webp'));
        $this->assertNull(StorageKey::fromStored('users' . DS, null));
        $this->assertNull(StorageKey::fromStored('users' . DS . '..' . DS, 'a.webp'));
        $this->assertNull(StorageKey::fromStored('users' . DS, '..' . DS . 'secret'));
    }

    public function testARecordsFilesShareOneFolder(): void
    {
        $this->assertSame('users' . DS . self::ID . DS, StorageKey::folderOf('users', self::ID));
    }
}
