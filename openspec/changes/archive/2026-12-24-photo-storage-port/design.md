# Design

## Context

See proposal.md (Why) for the motivation and specs/user-photos/spec.md for the behaviour to keep. Current state:

- `UsersTable::initialize()` calls `Uploads::attachImage($this, 'photo')`. This maps a custom `upload.file` column type and attaches the josegonzalez/upload behavior, which writes the re-encoded file (via league/flysystem) in `afterSave`.
- `UsersTable::afterDelete()` removes `users/<id>/` through `Uploads::deleteRecord()`.
- `App\UseCase\Users\ChangeUserPhoto` has four public methods (`allowed`, `change`, `remove`, `stored`). It builds queries (`find()->select()->where()`, `updateQuery()`), falls back to `TableRegistry`, and deletes or reads files through static `Uploads` calls.
- Users are deleted by the CakeDC Users plugin controller, not by app code. The app cannot wrap that call in a UseCase.
- `App\Storage\ImageProcessor` validates uploads and re-encodes them to a temporary square WebP (GD). It stays as is.

## Goals / Non-Goals

**Goals:**
- Follow `.claude/skills/guidelines/cakephp-mvc` for external I/O. File storage sits behind a port in `src/UseCase/Port`, with an adapter in `src/Infrastructure/<Vendor>`. No Table touches files, and no UseCase builds a query.
- The database and storage stay consistent when either side fails (spec "Replacing a photo removes the previous file").
- Keep the on-disk layout, so existing photos keep working without a migration.

**Non-Goals:**
- A generic upload framework for every table and field. Only the user photo needs it today. The key convention is generic, but there is a single caller.
- Streaming or CDN concerns for a future remote adapter.

## Decisions

### 1. Port: `App\UseCase\Port\ImageStoragePort`

```php
interface ImageStoragePort
{
    /** @throws ImageStorageFailed */
    public function store(string $sourcePath, string $key): void;
    public function delete(string $key): void;              // no-op when missing
    public function open(string $key): ?StreamInterface;    // null when missing
    public function deleteFolder(string $prefix): void;     // a record's folder
}
```

Next to the port: `final class ImageStorageFailed extends RuntimeException`. It uses only application types and PSR-7 `StreamInterface` (a PSR standard, not a vendor SDK), so a later S3 adapter fits without changing callers.

- `open()` returns a stream rather than a local path, so serving does not assume a local disk. Alternative considered: `path(): ?string`. It was rejected because it only works for local storage.
- The port has four methods, one per operation the photo flow needs. Separate ports per operation were rejected as fragmentation for one capability.

### 2. Storage key convention: `App\Domain\Storage\StorageKey`

`StorageKey` is a pure value object. It builds `<table>/<id>/<field>/` plus `<uuid>.webp`, splits it back into the `photo_dir`/`photo` columns (same format as today, `DS` separators), and refuses `..` and path separators in table or id.

- It lives in Domain because it is a pure rule with no ORM or HTTP, and is testable without a database.
- It replaces `Uploads::imageField()`/`path()` and keeps the convention in one place.

### 3. Adapter: `App\Infrastructure\LocalDisk\LocalDiskImageStorageAdapter`

- Constructor: the root directory, read from `Configure::read('Uploads.path')` at binding time with the same default as today.
- Implementation: plain PHP filesystem calls. It creates directories on demand, throws `ImageStorageFailed` on a copy failure, rejects keys containing `..`, and removes a folder recursively in `deleteFolder()`.
- Binding in `Application::services()`:
  `$container->add(ImageStoragePort::class, LocalDiskImageStorageAdapter::class)->addArgument(<root>)`.
- Alternative considered: Flysystem's local adapter. It was rejected because Flysystem only arrives transitively through josegonzalez/upload, which this change makes unused. The plain implementation is about 60 lines, and a future S3 adapter would use the AWS SDK directly.

### 4. UseCases (src/UseCase/Users), each `final`, `VerbNoun`, one `execute()`

| UseCase | Criterion | Flow |
|---|---|---|
| `ChangeUserPhoto::execute(array $actor, string $userId, ?UploadedFileInterface $file): void` | (c) a save followed by a file write; orchestrates DB and external storage with compensation | 1. Check permission (Table). 2. Validate (`ImageProcessor::validate`). 3. Re-encode (`ImageProcessor::squareWebp`). 4. `store()` under a new key. 5. `UsersTable::setPhoto()`. If the save fails: `delete()` the new key, then throw. 6. After the save: `delete()` the old key. 7. Activity entry. `ImageProcessor::cleanup()` runs in `finally`. |
| `RemoveUserPhoto::execute(array $actor, string $userId): void` | (c) clearing the columns followed by a file deletion | Check permission; load the photo (finder); if there is none, return. `UsersTable::clearPhoto()`, then `delete()` the old key, then the activity entry. |
| `OpenUserPhoto::execute(string $userId): ?StreamInterface` | Reads the DB and external storage together; a controller may not depend on a port or adapter | Finder for the photo columns, then `open()` the key. |

- Failures the user sees are a Domain exception, `App\Domain\Users\PhotoRejected`, carrying the existing translated message. The controller catches it and flashes it. This follows the domain.md rule: "Tables and UseCases throw it; controllers catch it". It replaces today's `?string` error returns. `ImageStorageFailed` and a failed save become `PhotoRejected` ("The photo could not be saved. Try again.").
- The old file is deleted only after the save, so a failed save never loses the previous photo. The new file is deleted when the save fails, so no orphan is left behind.
- Dependencies are injected through the constructor and registered in `Application::services()`: `UsersTable` via `TableContainer`, `ImageStoragePort`, and `ActivityLog`. The current `TableRegistry` fallback and nullable constructors are dropped.

### 5. Table: `UsersTable`

- Removed: the `Uploads::attachImage()` call, the `upload.file` type mapping, and `afterDelete()`.
- Added:
  - `findPhoto(SelectQuery $query, string $userId)`: selects `id`, `photo`, `photo_dir`.
  - `setPhoto(string $userId, string $dir, string $file): bool`: patches the two non-mass-assignable fields with `accessibleFields` and saves with `checkRules => false`, as today.
  - `clearPhoto(string $userId): void`.
  - `canChangePhotoOf(ArrayAccess|array $actor, string $userId): bool`: own id, or `UserRoleManager::canManage()` on the target loaded by a finder.
- These are single-Table operations without side effects, so they stay Table methods even though two UseCases call them.

### 6. Deleting a user: listener on `Model.afterDeleteCommit`

`App\Account\UserFilesListener`, registered next to `AccountActivityListener`, handles `Model.afterDeleteCommit` when the subject is `UsersTable`. It calls `ImageStoragePort::deleteFolder('users/<id>/')`.

- Why a listener: deletion happens inside the CakeDC plugin, so no app UseCase wraps it.
- Why `afterDeleteCommit` rather than `afterDelete`: a rolled-back deletion keeps the files (spec scenario).
- The listener receives the port from the container when it is registered.
- Alternative considered: keeping `afterDelete()` in the Table. It was rejected because a Table must never touch files.

### 7. Controller: `UserPhotoController`

- `update` → `ChangeUserPhoto`, `delete` → `RemoveUserPhoto`, `show` → `OpenUserPhoto`.
- `show` responds with `withBody($stream)` plus the same type and cache headers. Each action catches `PhotoRejected` to flash its message.
- Routes, redirects and templates do not change.

### 8. Dependency: `josegonzalez/cakephp-upload`

It is unused after this change. Removing it from `composer.json` (it also pulls in league/flysystem) is a separate, explicitly approved task: **needs approval**. Until then, the package stays installed and unused.

### Layer map

| Piece | Layer |
|---|---|
| `StorageKey`, `PhotoRejected` | Domain |
| `UsersTable` photo finder and methods | Table |
| `ChangeUserPhoto`, `RemoveUserPhoto`, `OpenUserPhoto` | UseCase |
| `ImageStoragePort`, `ImageStorageFailed` | UseCase/Port |
| `LocalDiskImageStorageAdapter` | Infrastructure |
| `UserFilesListener` | Event listener (entry point) |
| `UserPhotoController` | Controller |
| Entity `User`, templates, `UserPhotoHelper` | Unchanged |

## Risks / Trade-offs

- [The CakeDC delete path does not fire `afterDeleteCommit` (non-atomic delete or an outer transaction left open)] → An integration test deletes through `UsersTable::delete()`, as the plugin does. A second test checks that a rollback keeps the files.
- [A crash between the save and the old-file deletion leaves an orphan old file] → Acceptable: an orphan wastes space but never breaks a record. A later maintenance command could sweep unreferenced files.
- [`OpenUserPhoto` is a thin UseCase that is not reused] → Justified because the controller must not depend on the port. If the review disagrees, the fallback is to let the controller depend on the port, which is a reviewer call and not an `ArchitectureTest` rule.
- [The activity entry is saved after the photo change, outside a transaction] → Unchanged from before this change: if `ActivityLog::record()` throws, the photo is already changed and the user sees an error. Accepted; wrapping both in one transaction would also have to defer the file deletions until after the commit.
- [Deleting a user's files fails after the deletion committed] → `UserFilesListener` logs the error and leaves the folder as an orphan instead of turning a completed deletion into a 500.
- [Behaviour drift while replacing the behavior] → `UserPhotoTest` stays as the acceptance suite. Only `testTheNamingConventionIsGenericForAnyTableAndField` is replaced by a `StorageKey` unit test, because `Uploads::imageField()` disappears.

## Migration Plan

- No schema or data migration: same columns, same paths, same root.
- Deploy is a normal code deploy. To roll back, revert the commit; files written by either version are interchangeable.
