<?php
declare(strict_types=1);

namespace App\UseCase\Users;

use App\Account\ActivityLog;
use App\Domain\Storage\StorageKey;
use App\Domain\Users\PhotoRejected;
use App\Model\Table\UsersTable;
use App\UseCase\Port\ImageStoragePort;
use ArrayAccess;

/**
 * Remove a user's photo: the user stops pointing to it, then its file is deleted through
 * ImageStoragePort. Same permission as changing it (UsersTable::canChangePhotoOf()); recorded in the
 * account activity. Without a photo there is nothing to do.
 */
final class RemoveUserPhoto
{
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
     * @return void
     * @throws \App\Domain\Users\PhotoRejected When the actor may not change this user's photo.
     */
    public function execute(ArrayAccess|array $actor, string $userId): void
    {
        if (!$this->users->canChangePhotoOf($actor, $userId)) {
            throw new PhotoRejected(__('You cannot change the photo of this user.'));
        }
        $user = $this->users->find('photo', userId: $userId)->firstOrFail();
        $key = StorageKey::fromStored($user->get('photo_dir'), $user->get('photo'));
        if ($key === null) {
            return;
        }
        $this->users->clearPhoto($userId);
        $this->images->delete($key->path());
        $this->activity->record($userId, ActivityLog::PHOTO_REMOVED, actorId: (string)($actor['id'] ?? ''));
    }
}
