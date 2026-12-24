<?php
declare(strict_types=1);

namespace App\Account;

use App\Domain\Storage\StorageKey;
use App\Model\Table\UsersTable;
use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use Cake\Event\EventListenerInterface;
use Cake\Log\Log;
use Closure;
use Throwable;

/**
 * Deleting a user deletes all its files (`users/<id>/`), once the deletion is committed: a rolled
 * back deletion keeps them. Users are deleted by CakeDC's controller, so this listens to the table
 * event instead of wrapping the deletion in a UseCase.
 *
 * `Model.afterDeleteCommit` fires only when the deletion commits its own transaction: a user deleted
 * inside a caller's transaction (or with `atomic => false`) keeps its files. The user is already gone
 * when this runs, so a storage failure is logged, not thrown: the files stay as an orphan folder.
 */
final class UserFilesListener implements EventListenerInterface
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
        $folder = StorageKey::folderOf($table->getTable(), (string)$entity->get('id'));
        try {
            ($this->images)()->deleteFolder($folder);
        } catch (Throwable $e) {
            $id = (string)$entity->get('id');
            Log::error(sprintf('Could not delete the files of user %s (%s): %s', $id, $folder, $e->getMessage()));
        }
    }
}
