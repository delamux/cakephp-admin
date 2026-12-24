<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Model\Table\UsersTable;
use App\Test\TestCase\UserFactoryTrait;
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
}
