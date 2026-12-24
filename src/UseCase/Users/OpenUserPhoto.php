<?php
declare(strict_types=1);

namespace App\UseCase\Users;

use App\Domain\Storage\StorageKey;
use App\Model\Table\UsersTable;
use App\UseCase\Port\ImageStoragePort;
use Psr\Http\Message\StreamInterface;

/**
 * The stored photo of a user, to serve it: where it is comes from the user, the image from
 * ImageStoragePort (a controller depends on UseCases, never on a port or an adapter).
 */
final class OpenUserPhoto
{
    /**
     * @param \App\Model\Table\UsersTable $users Users table.
     * @param \App\UseCase\Port\ImageStoragePort $images Image storage.
     */
    public function __construct(private UsersTable $users, private ImageStoragePort $images)
    {
    }

    /**
     * @param string $userId User.
     * @return \Psr\Http\Message\StreamInterface|null The image, null without a photo or its file.
     */
    public function execute(string $userId): ?StreamInterface
    {
        $user = $this->users->find('photo', userId: $userId)->first();
        $key = $user === null ? null : StorageKey::fromStored($user->get('photo_dir'), $user->get('photo'));

        return $key === null ? null : $this->images->open($key->path());
    }
}
