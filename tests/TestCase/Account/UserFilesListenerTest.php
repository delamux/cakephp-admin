<?php
declare(strict_types=1);

namespace App\Test\TestCase\Account;

use App\Account\UserFilesListener;
use App\Test\TestCase\Fake\InMemoryImageStorage;
use App\Test\TestCase\UserFactoryTrait;
use Cake\Event\EventManager;
use Cake\Log\Log;
use Cake\ORM\Entity;
use Cake\TestSuite\TestCase;

/**
 * Deleting a user deletes its files once the deletion is committed.
 */
class UserFilesListenerTest extends TestCase
{
    use UserFactoryTrait;

    protected array $fixtures = ['app.Users', 'app.Roles'];

    private InMemoryImageStorage $images;

    protected function setUp(): void
    {
        parent::setUp();
        $this->images = new InMemoryImageStorage();
        $images = $this->images;
        EventManager::instance()->on(new UserFilesListener(fn() => $images));
    }

    public function testDeletesTheUsersFolderWhenTheDeletionCommits(): void
    {
        $user = $this->createUser();
        $this->images->files = ['users/' . $user->id . '/photo/a.webp' => 'x', 'users/other/photo/b.webp' => 'y'];

        $this->fetchTable('Users')->deleteOrFail($user);

        $this->assertSame(['users/other/photo/b.webp'], array_keys($this->images->files));
    }

    public function testKeepsTheFilesWhenTheDeletionIsRolledBack(): void
    {
        $user = $this->createUser();
        $this->images->files = ['users/' . $user->id . '/photo/a.webp' => 'x'];
        $users = $this->fetchTable('Users');

        $users->getConnection()->transactional(function () use ($users, $user): bool {
            $users->deleteOrFail($user);

            return false;
        });

        $this->assertCount(1, $this->images->files);
    }

    public function testIgnoresDeletionsInOtherTables(): void
    {
        $this->images->files = ['users/1/photo/a.webp' => 'x'];
        $roles = $this->fetchTable('Roles');

        $roles->dispatchEvent('Model.afterDeleteCommit', ['entity' => new Entity(['id' => '1'])]);

        $this->assertCount(1, $this->images->files);
    }

    public function testAStorageFailureIsLoggedWithoutBreakingTheDeletion(): void
    {
        Log::setConfig('memory', ['className' => 'Array', 'levels' => ['error']]);
        $user = $this->createUser();
        $this->images->failOnDeleteFolder = true;

        $this->fetchTable('Users')->deleteOrFail($user);

        $this->assertFalse($this->fetchTable('Users')->exists(['id' => $user->id]));
        $logged = implode("\n", Log::engine('memory')?->read() ?? []);
        Log::drop('memory');
        $this->assertStringContainsString((string)$user->id, $logged);
    }
}
