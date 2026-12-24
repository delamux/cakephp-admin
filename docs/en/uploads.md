# File uploads

**English** · [Español](../es/uploads.md)

Files go through a port, `App\UseCase\Port\ImageStoragePort`, implemented today by
`App\Infrastructure\LocalDisk\LocalDiskImageStorageAdapter` (bound in `Application::services()`). Keys follow one
convention for every entity, built by `App\Domain\Storage\StorageKey`. First use: the **user photo**.

## Naming convention

```
<table>/<id>/<field>/<uuid>.<ext>        e.g. users/0b6f2a4e-…/photo/9f1c…-….webp
```

| Part | Why |
| --- | --- |
| `<table>/<id>/` first | Deleting the record deletes its whole folder (`ImageStoragePort::deleteFolder()`, after the deletion commits): nothing orphaned, GDPR-compliant |
| `<field>/` | An entity can have several files (photo, contract…) without mixing them |
| New `<uuid>` on every upload | Nothing is ever overwritten; the URL changes and the browser cache invalidates itself |
| Never the client's file name | It may contain personal data ("Passport_John_Smith.jpg"), odd characters or `../`; its extension is chosen by whoever uploads it |
| `<ext>` from the real type | Images are re-encoded and are always `.webp` |

Who uploaded the file isn't part of the path (the record's owner isn't always the uploader): it's recorded in the
[account activity](account-activity.md).

## Storage

- **Private and outside `webroot`**: `Uploads.path` (`UPLOADS_PATH`, default `storage/uploads/`). nginx doesn't
  serve them: a controller that checks the session delivers them, so the CSP stays `img-src 'self'`.
- **Production**: persistent Docker volume `uploads` mounted at `/app/storage/uploads` on `app` and `worker`
  (`compose.prod.yaml`, `compose.coolify.yaml`); Coolify keeps it across deploys.
  - **Backups:** the volume must be backed up **together with the database** ([Operations](operations.md#backups)).
  - **Replicas:** while files live on a local volume, **a single `app` replica**. To scale, the next step is a
    S3 adapter in `src/Infrastructure/S3/` implementing `ImageStoragePort`, bound instead of the local one.
- In dev, `storage/uploads/` lives in the mounted repository (ignored by git and excluded from the Docker image).

## User photo

| | |
| --- | --- |
| Where it's changed | **Photo** card on the profile (your own) and on the user edit page (someone else's) |
| Who | Everyone their own; with admin access, other users' too, **never a superadmin's unless you're a superadmin** (`UserRoleManager::canManage()`) |
| What's accepted | JPEG, PNG or WebP **by their actual content** (`finfo` + `getimagesize`, not the extension or the type reported by the browser), up to 2 MB and 6000 × 6000 px |
| What's stored | Re-encoded with GD as a **256 × 256 square WebP** (centred crop, EXIF orientation applied): EXIF metadata —such as the GPS position— and any content hidden in the file are removed |
| When replaced / removed | The previous file is deleted; "Photo changed / removed" is recorded in the activity, along with who did it |
| When the user is deleted | The whole `users/<id>/` is deleted |
| How it's served | `/user-photo/show/<id>?v=<file>`: only with an active session, `Cache-Control: private, max-age=31536000, immutable` |
| Where it's shown | Profile, user page, users list, dashboard and sidebar (`$this->UserPhoto->url($user)`); without a photo, the initials |

CakeDC's `avatar` column is kept for social login; the uploaded photo is `photo` + `photo_dir`, which **can't be
assigned from forms**: only `UsersTable::setPhoto()`/`clearPhoto()` write them, called by the photo use cases
(`ChangeUserPhoto`, `RemoveUserPhoto`). A failed save deletes the newly stored file and keeps the previous one.

## Adding a file to another entity

Image (e.g. a customer's logo):

1. Migration with two text columns: `logo` (name) and `logo_dir` (folder).
2. In the Table: a finder for the two columns and `setLogo()`/`clearLogo()` methods (like `UsersTable::setPhoto()`);
   the Table never touches files.
3. In the entity, `logo` and `logo_dir` kept out of `$_accessible`.
4. A use case that validates with `ImageProcessor::validate()`, stores the re-encoded file with
   `ImageStoragePort::store()` under `StorageKey::newFile('customers', $id, 'logo', 'webp')`, then saves the
   columns; if the save fails it deletes the new file, otherwise the previous one. `ChangeUserPhoto` is the example.
5. Deleting the record: a listener on `Model.afterDeleteCommit` calling `ImageStoragePort::deleteFolder()` (like
   `App\Account\UserFilesListener`).
6. A controller that serves it after checking permissions, through a use case (like `OpenUserPhoto`).

Other files (PDFs, documents): same convention and same steps (without the
image re-encoding; validate the real type with `finfo` and store that type's extension, never the client's).
