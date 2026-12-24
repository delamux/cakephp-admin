<?php
declare(strict_types=1);

namespace App\Test\TestCase\UseCase\Users;

use App\Model\Table\UsersTable;
use App\Test\TestCase\Fake\InMemoryImageStorage;
use App\Test\TestCase\UserFactoryTrait;
use App\UseCase\Users\OpenUserPhoto;
use Cake\TestSuite\TestCase;

/**
 * Opening a user's photo reads where it is from the user and the image from ImageStoragePort.
 */
class OpenUserPhotoTest extends TestCase
{
    use UserFactoryTrait;

    protected array $fixtures = ['app.Users'];

    private UsersTable $users;

    private InMemoryImageStorage $images;

    private OpenUserPhoto $openPhoto;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createUser();
        /** @var \App\Model\Table\UsersTable $users */
        $users = $this->fetchTable('Users');
        $this->users = $users;
        $this->images = new InMemoryImageStorage();
        $this->openPhoto = new OpenUserPhoto($this->users, $this->images);
    }

    public function testOpensTheStoredPhoto(): void
    {
        $id = (string)$this->createUser()->id;
        $dir = 'users' . DS . $id . DS . 'photo' . DS;
        $this->users->setPhoto($id, $dir, 'a.webp');
        $this->images->files[$dir . 'a.webp'] = 'image bytes';

        $this->assertSame('image bytes', (string)$this->openPhoto->execute($id));
    }

    public function testFindsNothingWhenTheUserHasNoPhoto(): void
    {
        $id = (string)$this->createUser()->id;

        $this->assertNull($this->openPhoto->execute($id));
    }

    public function testFindsNothingWhenThePhotoFileIsMissing(): void
    {
        $id = (string)$this->createUser()->id;
        $this->users->setPhoto($id, 'users/' . $id . '/photo/', 'gone.webp');

        $this->assertNull($this->openPhoto->execute($id));
    }

    public function testFindsNothingForAnUnknownUser(): void
    {
        $this->assertNull($this->openPhoto->execute('00000000-0000-4000-8000-000000000000'));
    }
}
