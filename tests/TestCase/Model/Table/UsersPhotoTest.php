<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Model\Table\UsersTable;
use App\Test\TestCase\UserFactoryTrait;
use Cake\Event\EventInterface;
use Cake\TestSuite\TestCase;

/**
 * Photo columns of a user (`photo`, `photo_dir`): never mass-assigned, written only through these
 * methods by the photo UseCases.
 */
class UsersPhotoTest extends TestCase
{
    use UserFactoryTrait;

    protected array $fixtures = ['app.Users'];

    private UsersTable $users;

    protected function setUp(): void
    {
        parent::setUp();
        /** @var \App\Model\Table\UsersTable $users */
        $users = $this->fetchTable('Users');
        $this->users = $users;
    }

    public function testPhotoFinderLoadsOnlyThePhotoColumns(): void
    {
        $id = (string)$this->createUser()->id;

        $user = $this->users->find('photo', userId: $id)->firstOrFail();

        $this->assertEqualsCanonicalizing(['id', 'photo', 'photo_dir'], array_keys($user->toArray()));
        $this->assertSame($id, (string)$user->id);
    }

    public function testSetsAndClearsThePhotoColumnsThoughTheyAreNotMassAssignable(): void
    {
        $id = (string)$this->createUser()->id;

        $this->assertTrue($this->users->setPhoto($id, 'users/' . $id . '/photo/', 'a.webp'));
        $user = $this->users->get($id);
        $this->assertSame(['users/' . $id . '/photo/', 'a.webp'], [$user->photo_dir, $user->photo]);

        $this->users->clearPhoto($id);
        $user = $this->users->get($id);
        $this->assertSame([null, null], [$user->photo_dir, $user->photo]);
    }

    public function testSettingThePhotoReportsAnAbortedSave(): void
    {
        $id = (string)$this->createUser()->id;
        $this->users->getEventManager()->on('Model.beforeSave', function (EventInterface $event): void {
            $event->stopPropagation();
            $event->setResult(false);
        });

        $this->assertFalse($this->users->setPhoto($id, 'users/' . $id . '/photo/', 'a.webp'));
        $this->assertNull($this->users->get($id)->photo);
    }
}
