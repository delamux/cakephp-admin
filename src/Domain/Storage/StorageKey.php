<?php
declare(strict_types=1);

namespace App\Domain\Storage;

use Cake\Utility\Text;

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
        return new self($table . DS . $id . DS . $field . DS, Text::uuid() . '.' . $extension);
    }

    /**
     * @return string Folder and file name.
     */
    public function path(): string
    {
        return $this->dir . $this->file;
    }
}
