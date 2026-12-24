<?php
declare(strict_types=1);

namespace App\Domain\Storage;

use Cake\Utility\Text;
use InvalidArgumentException;

/**
 * Where an uploaded file lives, relative to the storage root. One convention for every record:
 *
 *     <table>/<id>/<field>/<uuid>.<ext>      e.g. users/0b6f…/photo/9f1c….webp
 *
 * - never the client's file name (personal data, odd characters, a spoofable extension),
 * - a new uuid per upload (no overwrite, browser caches invalidated),
 * - the record id first, so a record's files share one folder (folderOf()).
 * `dir` and `file` are what the record stores (e.g. `photo_dir` and `photo`).
 */
final class StorageKey
{
    /**
     * @param string $dir Folder, with trailing separator.
     * @param string $file File name.
     */
    private function __construct(public readonly string $dir, public readonly string $file)
    {
    }

    /**
     * @param string $table Table name.
     * @param string $id Record id.
     * @param string $field Field.
     * @param string $extension Extension, without the dot.
     * @return self
     */
    public static function newFile(string $table, string $id, string $field, string $extension): self
    {
        $file = Text::uuid() . '.' . self::extension($extension);

        return new self(self::folderOf($table, $id) . self::segment($field) . DS, $file);
    }

    /**
     * @param string|null $dir Stored folder.
     * @param string|null $file Stored file name.
     * @return self|null Null when nothing is stored or the value would escape the root.
     */
    public static function fromStored(?string $dir, ?string $file): ?self
    {
        if (!$dir || !$file || str_contains($dir . $file, '..')) {
            return null;
        }

        return new self($dir, $file);
    }

    /**
     * @param string $table Table name.
     * @param string $id Record id.
     * @return string The folder holding every file of the record, with trailing separator.
     */
    public static function folderOf(string $table, string $id): string
    {
        return self::segment($table) . DS . self::segment($id) . DS;
    }

    /**
     * @return string Folder and file name.
     */
    public function path(): string
    {
        return $this->dir . $this->file;
    }

    /**
     * @param string $segment One path segment.
     * @return string The segment, when safe.
     * @throws \InvalidArgumentException When it is empty or could leave its folder.
     */
    private static function segment(string $segment): string
    {
        if ($segment === '' || $segment === '..' || $segment === '.' || strpbrk($segment, '/\\') !== false) {
            throw new InvalidArgumentException(sprintf('Unsafe storage path segment "%s".', $segment));
        }

        return $segment;
    }

    /**
     * @param string $extension Extension, without the dot.
     * @return string The same extension.
     * @throws \InvalidArgumentException Unless it is only letters and digits.
     */
    private static function extension(string $extension): string
    {
        if (preg_match('/^[a-z0-9]+$/i', $extension) !== 1) {
            throw new InvalidArgumentException(sprintf('Unsafe file extension "%s".', $extension));
        }

        return $extension;
    }
}
