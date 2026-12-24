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

    public function testSetsThePhotoColumnsThoughTheyAreNotMassAssignable(): void
    {
        $id = (string)$this->createUser()->id;

        $saved = $this->users->setPhoto($id, 'users/' . $id . '/photo/', 'a.webp');

        $user = $this->users->get($id);
        $this->assertTrue($saved);
        $this->assertSame(['users/' . $id . '/photo/', 'a.webp'], [$user->photo_dir, $user->photo]);
    }

    public function testClearsThePhotoColumns(): void
    {
        $id = (string)$this->createUser()->id;
        $this->users->setPhoto($id, 'users/' . $id . '/photo/', 'a.webp');

        $this->users->clearPhoto($id);

        $user = $this->users->get($id);
        $this->assertSame([null, null], [$user->photo_dir, $user->photo]);
    }

    public function testThePhotoKeyPointsToTheStoredFile(): void
    {
        $id = (string)$this->createUser()->id;
        $this->users->setPhoto($id, 'users/' . $id . '/photo/', 'a.webp');

        $key = $this->users->photoKeyOf($id);

        $this->assertSame('users/' . $id . '/photo/a.webp', $key?->path());
    }

    public function testThereIsNoPhotoKeyWithoutAPhotoOrAUser(): void
    {
        $id = (string)$this->createUser()->id;

        $this->assertNull($this->users->photoKeyOf($id));
        $this->assertNull($this->users->photoKeyOf('00000000-0000-4000-8000-000000000000'));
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

    public function testWhoMayChangeAPhoto(): void
    {
        $user = $this->createUser();
        $other = $this->createUser();
        $admin = $this->createUser(['role' => 'admin']);
        $super = $this->createUser(['role' => 'superadmin', 'is_superuser' => true]);

        $this->assertTrue($this->users->canChangePhotoOf($user->toArray(), (string)$user->id), 'Own photo');
        $this->assertFalse($this->users->canChangePhotoOf($user->toArray(), (string)$other->id), 'Someone else');
        $this->assertTrue($this->users->canChangePhotoOf($admin->toArray(), (string)$user->id), 'Admin on a user');
        $this->assertFalse($this->users->canChangePhotoOf($admin->toArray(), (string)$super->id), 'Admin on a superadmin');
        $this->assertTrue($this->users->canChangePhotoOf($super->toArray(), (string)$admin->id), 'Superadmin on anyone');
        $this->assertFalse($this->users->canChangePhotoOf($admin->toArray(), '00000000-0000-4000-8000-000000000000'), 'Unknown user');
    }
}
