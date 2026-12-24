<?php
declare(strict_types=1);

namespace App\Account;

use App\Domain\Storage\StorageKey;
use App\Model\Table\UsersTable;
use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use Cake\Event\EventListenerInterface;
use Closure;

/**
 * Deleting a user deletes all its files (`users/<id>/`), once the deletion is committed: a rolled
 * back deletion keeps them. Users are deleted by CakeDC's controller, so this listens to the table
 * event instead of wrapping the deletion in a UseCase.
 */
class UserFilesListener implements EventListenerInterface
{
    /**
     * @param \Closure(): \App\UseCase\Port\ImageStoragePort $images Image storage, resolved when needed
     *   (the container is not ready when listeners are registered).
     */
    public function __construct(private Closure $images)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function implementedEvents(): array
    {
        return ['Model.afterDeleteCommit' => 'afterDeleteCommit'];
    }

    /**
     * @param \Cake\Event\EventInterface<object> $event Event.
     * @param \Cake\Datasource\EntityInterface $entity Deleted record.
     * @return void
     */
    public function afterDeleteCommit(EventInterface $event, EntityInterface $entity): void
    {
        $table = $event->getSubject();
        if (!$table instanceof UsersTable) {
            return;
        }
        /** @var \App\UseCase\Port\ImageStoragePort $images */
        $images = ($this->images)();
        $images->deleteFolder(StorageKey::folderOf($table->getTable(), (string)$entity->get('id')));
    }
}
