# Tasks

Run every command with the project prefix: `docker compose exec -T app <command>`.

## 1. Domain: storage key and photo rejection

- [x] 1.1 RED `tests/TestCase/Domain/Storage/StorageKeyTest.php`: a key for (`users`, id, `photo`) is `users/<id>/photo/<uuid>.webp` and splits into `photo_dir` = `users/<id>/photo/` and `photo` = `<uuid>.webp` (DS separators) → GREEN `src/Domain/Storage/StorageKey.php` → COMMIT `feat(domain): add StorageKey for uploaded file keys` → REFACTOR. Verify: the test passes.
- [x] 1.2 RED StorageKey refuses a table or id containing `..`, `/` or `\` and rebuilds a key from stored `photo_dir` + `photo` (rejecting `..`) → GREEN → COMMIT `feat(domain): reject unsafe storage keys` → REFACTOR. Verify: the test passes.
- [x] 1.3 Add `src/Domain/Users/PhotoRejected.php` (exception carrying the user message), covered by the UseCase tests in group 4. Verify: `vendor/bin/phpunit tests/TestCase/ArchitectureTest.php` stays green (`domain-is-pure`).

## 2. Port and local-disk adapter

- [x] 2.1 Add `src/UseCase/Port/ImageStoragePort.php` and `src/UseCase/Port/ImageStorageFailed.php` as in design §1. Verify: `vendor/bin/phpstan analyse` is green.
- [x] 2.2 RED `tests/TestCase/Infrastructure/LocalDisk/LocalDiskImageStorageAdapterTest.php` against a temporary root: `store()` copies the file to `<root>/<key>` creating directories, `open()` returns its stream, and `open()` returns null for a missing key → GREEN `src/Infrastructure/LocalDisk/LocalDiskImageStorageAdapter.php` → COMMIT `feat(storage): add local disk image storage adapter` → REFACTOR. Verify: the test passes.
- [x] 2.3 RED adapter: `delete()` removes a file and is a no-op when it is missing; `deleteFolder('users/<id>/')` removes the whole folder; a key with `..` is refused; `store()` throws `ImageStorageFailed` when the source is unreadable → GREEN → COMMIT `feat(storage): delete files and folders in the local disk adapter` → REFACTOR. Verify: the test passes.
- [x] 2.4 Bind `ImageStoragePort` to `LocalDiskImageStorageAdapter` in `Application::services()` with the root from `Configure::read('Uploads.path')` (same default as today). Verify: a container test resolves `ImageStoragePort::class` to the adapter (add the class to `DeliveryLayerTest::testUseCasesAndCommandsResolveFromTheContainer`), and `ArchitectureTest` is green.

## 3. Table: photo finder and methods on UsersTable

- [x] 3.1 RED `tests/TestCase/Model/Table/UsersTableTest.php`: `find('photo', userId: $id)` returns only `id`, `photo` and `photo_dir` → GREEN `UsersTable::findPhoto()` → COMMIT `feat(users): add photo finder` → REFACTOR. Verify: the test passes.
- [x] 3.2 RED `setPhoto($id, $dir, $file)` saves both columns although they are not mass-assignable, and returns false when the save is aborted (a `Model.beforeSave` listener that stops the event); `clearPhoto($id)` nulls both → GREEN → COMMIT `feat(users): set and clear the photo columns` → REFACTOR. Verify: the tests pass.
- [x] 3.3 RED `canChangePhotoOf($actor, $id)`: true for one's own id, true for an admin on a regular user, false for an admin on a superadmin, false for a user on someone else → GREEN (target loaded by a finder, rule via `UserRoleManager::canManage()`) → COMMIT `feat(users): photo permission check on UsersTable` → REFACTOR. Verify: the tests pass.

## 4. UseCases: change, remove, open

Tests use real Tables and fixtures plus an in-memory fake `ImageStoragePort` (`tests/TestCase/UseCase/Users/InMemoryImageStorage.php`) that records keys and can fail on `store()`.

- [x] 4.1 RED `tests/TestCase/UseCase/Users/ChangeUserPhotoTest.php`: a valid upload stores a 256 × 256 WebP under a `users/<id>/photo/<uuid>.webp` key, saves `photo`/`photo_dir`, and records `PHOTO_CHANGED` with the actor → GREEN rewrite `ChangeUserPhoto` as `final` with one `execute()` and constructor-injected `UsersTable`, `ImageStoragePort` and `ActivityLog` → COMMIT `refactor(users): ChangeUserPhoto stores through ImageStoragePort` → REFACTOR. Verify: the test passes.
- [x] 4.2 RED ChangeUserPhoto rejections throw `PhotoRejected` with the existing messages: not permitted, no file, invalid image; nothing is stored → GREEN → COMMIT `feat(users): reject invalid photo changes with PhotoRejected` → REFACTOR. Verify: the tests pass.
- [x] 4.3 RED compensation: replacing deletes the old key only after the save; when the save is aborted, the new key is deleted, the old key is kept and `PhotoRejected` ("could not be saved") is thrown; when `store()` fails, the record is unchanged → GREEN → COMMIT `feat(users): roll back stored photo when saving the user fails` → REFACTOR. Verify: the tests pass.
- [x] 4.4 RED `tests/TestCase/UseCase/Users/RemoveUserPhotoTest.php`: clears the columns, deletes the key and records `PHOTO_REMOVED`; a no-op without a photo (no activity); a permission refusal throws `PhotoRejected` → GREEN `src/UseCase/Users/RemoveUserPhoto.php` → COMMIT `feat(users): add RemoveUserPhoto use case` → REFACTOR. Verify: the tests pass.
- [x] 4.5 RED `tests/TestCase/UseCase/Users/OpenUserPhotoTest.php`: returns the stream of the stored photo; returns null when there is no photo or the file is missing → GREEN `src/UseCase/Users/OpenUserPhoto.php` → COMMIT `feat(users): add OpenUserPhoto use case` → REFACTOR. Verify: the tests pass.
- [x] 4.6 Register `ChangeUserPhoto`, `RemoveUserPhoto` and `OpenUserPhoto` in `Application::services()` with their arguments (`TableContainer` for `UsersTable`). Verify: they resolve in the `DeliveryLayerTest` container test, and `ArchitectureTest` (`core-does-not-import-infrastructure`) is green.

## 5. Controller and removal of the Upload behavior

- [x] 5.1 RED in `tests/TestCase/Controller/UserPhotoTest.php`, add a case: a failing save flashes "The photo could not be saved. Try again." and keeps the previous photo → GREEN switch `UserPhotoController::update`/`delete`/`show` to the three UseCases, catching `PhotoRejected` to flash it, and `show` responding `withBody($stream)` with the same type and cache headers → COMMIT `refactor(users): UserPhotoController uses photo use cases` → REFACTOR. Verify: the whole `UserPhotoTest` passes unchanged apart from the new case.
- [x] 5.2 Remove `Uploads::attachImage()` and the `upload.file` mapping from `UsersTable::initialize()`, and update the `User`/`UsersTable` docblocks that mention Uploads. Verify: `UserPhotoTest` and `UsersTableTest` pass.

## 6. Deleting a user deletes their files

- [x] 6.1 RED in `UserPhotoTest`: `testDeletingTheUserDeletesItsFiles` keeps passing once `afterDelete()` is gone, and a new case checks that a deletion inside a rolled-back `transactional()` keeps the file → GREEN `src/Account/UserFilesListener.php` on `Model.afterDeleteCommit` for `UsersTable`, calling `deleteFolder()` with the user's prefix, registered in `Application` next to `AccountActivityListener`; remove `UsersTable::afterDelete()` → COMMIT `refactor(users): delete user files after the delete commits` → REFACTOR. Verify: both tests pass.

## 7. Cleanup

- [x] 7.1 Delete `src/Storage/Uploads.php`. Replace `testTheNamingConventionIsGenericForAnyTableAndField` with the `StorageKey` coverage from group 1. Update `config/app.php`'s `Uploads` comment and the docs that mention `App\Storage\Uploads` (`docs/en`, `docs/es`). Verify: `grep -rn "Storage\\\\Uploads" src tests config docs` finds nothing, and the suite passes.
- [ ] 7.2 (Needs approval) Ask the user whether to remove `josegonzalez/cakephp-upload` from `composer.json`. Only if approved, run `composer remove josegonzalez/cakephp-upload`. Verify: `composer check` is green.

## 8. Validation

- [x] 8.1 Run `/task-validate`. Verify: phpcs, PHPStan and every test are green.
- [x] 8.2 Run `/task-code-review` and fix what it reports. Verify: no open findings.
- [x] 8.3 Run `/task-architecture-review` and fix what it reports. Verify: `ArchitectureTest` is green and nothing is added to `ALLOWED`.
- [x] 8.4 Run `/task-testing-review` and fix what it reports. Verify: every spec scenario in specs/user-photos/spec.md maps to a test.
- [x] 8.5 Run `/task-qa` against specs/user-photos/spec.md on http://localhost:8080 (upload, replace, remove, view, delete user). Verify: every scenario passes in the browser.
- [x] 8.6 Commit all remaining changes with a conventional commit message (`refactor(users): move photo storage behind ImageStoragePort`). Verify: `git status` is clean for the change's files.

## Workflow follow-up

- Archive with `/openspec-archive-change` once validation and the reviews are green.
