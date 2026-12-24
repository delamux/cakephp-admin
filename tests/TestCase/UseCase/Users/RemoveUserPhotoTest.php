<?php
declare(strict_types=1);

namespace App\Test\TestCase\UseCase\Users;

use App\Account\ActivityLog;
use App\Domain\Users\PhotoRejected;
use App\Model\Table\UsersTable;
use App\Test\TestCase\Fake\InMemoryImageStorage;
use App\Test\TestCase\UserFactoryTrait;
use App\UseCase\Users\RemoveUserPhoto;
use Cake\TestSuite\TestCase;

/**
 * Removing a photo clears the user's photo and deletes its file through ImageStoragePort.
 */
class RemoveUserPhotoTest extends TestCase
{
    use UserFactoryTrait;

    protected array $fixtures = ['app.Users', 'app.AccountActivities'];

    private UsersTable $users;

    private InMemoryImageStorage $images;

    private RemoveUserPhoto $removePhoto;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createUser();
        /** @var \App\Model\Table\UsersTable $users */
        $users = $this->fetchTable('Users');
        $this->users = $users;
        $this->images = new InMemoryImageStorage();
        $this->removePhoto = new RemoveUserPhoto($this->users, $this->images, new ActivityLog());
    }

    private function withPhoto(string $id): string
    {
        $dir = 'users' . DS . $id . DS . 'photo' . DS;
        $this->users->setPhoto($id, $dir, 'a.webp');
        $this->images->files[$dir . 'a.webp'] = 'image';

        return $dir . 'a.webp';
    }

    public function testClearsThePhotoDeletesItsFileAndRecordsIt(): void
    {
        $user = $this->createUser();
        $id = (string)$user->id;
        $this->withPhoto($id);

        $this->removePhoto->execute($user->toArray(), $id);

        $fresh = $this->users->get($id);
        $this->assertSame([null, null], [$fresh->photo_dir, $fresh->photo]);
        $this->assertSame([], $this->images->files);
        $events = $this->fetchTable('AccountActivities')->find()->where(['user_id' => $id])->all()->extract('event')->toList();
        $this->assertSame([ActivityLog::PHOTO_REMOVED], $events);
    }

    public function testWithoutAPhotoNothingHappens(): void
    {
        $user = $this->createUser();

        $this->removePhoto->execute($user->toArray(), (string)$user->id);

        $this->assertSame(0, $this->fetchTable('AccountActivities')->find()->where(['user_id' => $user->id])->count());
    }

    public function testAUserCannotRemoveSomeoneElsesPhoto(): void
    {
        $user = $this->createUser();
        $other = $this->createUser();
        $key = $this->withPhoto((string)$other->id);

        try {
            $this->removePhoto->execute($user->toArray(), (string)$other->id);
            $this->fail('Expected PhotoRejected');
        } catch (PhotoRejected $e) {
            $this->assertSame('You cannot change the photo of this user.', $e->getMessage());
        }
        $this->assertArrayHasKey($key, $this->images->files);
        $this->assertSame('a.webp', $this->users->get((string)$other->id)->photo);
    }
}
