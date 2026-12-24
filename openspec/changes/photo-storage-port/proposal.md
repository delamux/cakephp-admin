# Proposal

## Why

User photos break the layer rules that `.claude/skills/guidelines/cakephp-mvc` now defines for external I/O. `UsersTable` writes and deletes files itself (the josegonzalez/upload behavior and `afterDelete()`), though a Table must never write files. `ChangeUserPhoto` reaches the disk through the static `App\Storage\Uploads` helper instead of a port, and it builds its own queries. The ports-and-adapters decision puts file storage behind a port in `src/UseCase/Port` with an adapter in `src/Infrastructure/<Vendor>`. Photos are the only storage the admin has, so this change applies the decision first to photos and gives later storage (such as S3) one seam to plug into.

## What Changes

- New port `App\UseCase\Port\ImageStoragePort`: stores an image under a key, deletes it, resolves it for reading, and deletes all of a record's files. It uses application types only.
- New local-disk adapter in `src/Infrastructure/LocalDisk/`, bound to the port in `Application::services()`. It keeps today's private root (`Uploads.path`, outside webroot) and the `<table>/<id>/<field>/<uuid>.webp` convention.
- Photo use cases orchestrate the database and storage, with compensation:
  - store the re-encoded file, then save `photo`/`photo_dir`;
  - if the save fails, delete the new file;
  - delete the previous file only after the save succeeds.
- `ChangeUserPhoto` is split into UseCases shaped `VerbNoun` with one `execute()`: change, remove, and find the stored photo for serving. The permission check stays shared.
- Photo queries move to `UsersTable` finders and methods: load the photo columns, set and clear the photo. No UseCase builds a query.
- **BREAKING (internal):** the Upload behavior is removed from `UsersTable` and `afterDelete()` no longer touches files. A listener on the Users delete-commit event deletes the user's folder through the port. `App\Storage\Uploads` is removed.
- The existing `UserPhotoTest` behaviours keep passing: the HTTP endpoints, flash messages, file format and activity entries do not change.

## Capabilities

### New Capabilities
- `user-photos`: uploading, replacing, removing and serving a user's profile photo. Covers validation, private storage, permissions, cleanup on user deletion, and consistency between the database and storage when one side fails.

### Modified Capabilities
_None: there are no existing specs yet._

## Non-goals

- An S3 (or any remote) adapter. The port makes it possible; it is a later change.
- Refactoring `src/Service/UserRoleManager` (still in `ALLOWED`); the photo permission check keeps calling it.
- Changing photo formats, size limits, routes, templates or `UserPhotoHelper` URLs.
- Moving existing files: the on-disk layout stays the same, so no data migration.

## Impact

- **Layers:**
  - UseCase: the photo UseCases plus the new `UseCase/Port`.
  - Table: `UsersTable` loses the Upload behavior and the file `afterDelete()`, and gains photo finders and methods.
  - Controller: `UserPhotoController` calls the new UseCases.
  - Infrastructure: new local-disk adapter.
  - Event listener: deletes a user's files after the Users delete commits.
  - Not affected: Entity (`photo`/`photo_dir` unchanged), Domain, Template, Command.
- **Tables:** `Users` (columns `photo`, `photo_dir`; no schema change).
- **Code:**
  - Changed: `src/Model/Table/UsersTable.php`, `src/UseCase/Users/ChangeUserPhoto.php`, `src/Controller/UserPhotoController.php`, `src/Application.php`.
  - Removed: `src/Storage/Uploads.php`.
  - Kept: `src/Storage/ImageProcessor.php` (validation and re-encoding).
  - Tests: `tests/TestCase/Controller/UserPhotoTest.php`.
- **Dependencies:** `josegonzalez/cakephp-upload` is no longer used once the behavior goes. Removing it from `composer.json` needs approval (see design).
- **Config:** `Uploads.path` stays and is read by the adapter binding.
