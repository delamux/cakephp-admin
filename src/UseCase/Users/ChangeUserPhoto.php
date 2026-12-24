<?php
declare(strict_types=1);

namespace App\UseCase\Users;

use App\Account\ActivityLog;
use App\Domain\Storage\StorageKey;
use App\Domain\Users\PhotoRejected;
use App\Model\Table\UsersTable;
use App\Storage\ImageProcessor;
use App\UseCase\Port\ImageStorageFailed;
use App\UseCase\Port\ImageStoragePort;
use ArrayAccess;
use Psr\Http\Message\UploadedFileInterface;
use RuntimeException;
use Throwable;

/**
 * Change a user's photo. Own photo always; another user's only with admin access and never a
 * superadmin's unless the actor is one (UsersTable::canChangePhotoOf()). The image is validated by
 * its content and re-encoded (App\Storage\ImageProcessor), stored through ImageStoragePort, then the
 * user points to it. A failed save deletes the new file and keeps the previous one; the previous
 * file goes only once the new one is saved. The change goes to the account activity (with who did it).
 */
final class ChangeUserPhoto
{
    private const SIZE = 256;

    /**
     * @param \App\Model\Table\UsersTable $users Users table.
     * @param \App\UseCase\Port\ImageStoragePort $images Image storage.
     * @param \App\Account\ActivityLog $activity Activity log.
     */
    public function __construct(
        private UsersTable $users,
        private ImageStoragePort $images,
        private ActivityLog $activity,
    ) {
    }

    /**
     * @param \ArrayAccess<string, mixed>|array<string, mixed> $actor Signed-in user.
     * @param string $userId Target user.
     * @param \Psr\Http\Message\UploadedFileInterface|null $file Upload (`photo` field).
     * @return void
     * @throws \App\Domain\Users\PhotoRejected With the message for the user.
     */
    public function execute(ArrayAccess|array $actor, string $userId, ?UploadedFileInterface $file): void
    {
        if (!$this->users->canChangePhotoOf($actor, $userId)) {
            throw new PhotoRejected(__('You cannot change the photo of this user.'));
        }
        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            throw new PhotoRejected(__('Choose a photo first.'));
        }
        $error = ImageProcessor::validate($file);
        if ($error !== null) {
            throw new PhotoRejected($error);
        }

        $current = $this->users->find('photo', userId: $userId)->firstOrFail();
        $previous = StorageKey::fromStored($current->get('photo_dir'), $current->get('photo'));
        $key = StorageKey::newFile($this->users->getTable(), $userId, 'photo', 'webp');
        try {
            $this->images->store($this->squareWebp($file), $key->path());
        } catch (ImageStorageFailed $e) {
            throw new PhotoRejected(__('The photo could not be saved. Try again.'), 0, $e);
        } finally {
            ImageProcessor::cleanup();
        }
        try {
            $saved = $this->users->setPhoto($userId, $key->dir, $key->file);
        } catch (Throwable $e) {
            $this->images->delete($key->path());
            throw $e;
        }
        if (!$saved) {
            $this->images->delete($key->path());
            throw new PhotoRejected(__('The photo could not be saved. Try again.'));
        }
        if ($previous !== null) {
            $this->images->delete($previous->path());
        }
        $this->activity->record($userId, ActivityLog::PHOTO_CHANGED, actorId: (string)($actor['id'] ?? ''));
    }

    /**
     * @param \Psr\Http\Message\UploadedFileInterface $file Validated upload.
     * @return string Path of the re-encoded image (removed by ImageProcessor::cleanup()).
     * @throws \App\Domain\Users\PhotoRejected When GD cannot decode it (e.g. a truncated file).
     */
    private function squareWebp(UploadedFileInterface $file): string
    {
        try {
            return ImageProcessor::squareWebp((string)$file->getStream()->getMetadata('uri'), self::SIZE);
        } catch (RuntimeException $e) {
            throw new PhotoRejected(__('The photo must be a JPEG, PNG or WebP image.'), 0, $e);
        }
    }
}
