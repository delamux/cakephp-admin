<?php
declare(strict_types=1);

namespace App\Test\TestCase\UseCase\Users;

use App\Account\ActivityLog;
use App\Model\Table\UsersTable;
use App\Test\TestCase\ImageUploadTrait;
use App\Test\TestCase\UserFactoryTrait;
use App\UseCase\Users\ChangeUserPhoto;
use Cake\TestSuite\TestCase;

/**
 * Changing a photo stores the re-encoded image through ImageStoragePort and points the user to it,
 * keeping storage and database consistent when either side fails.
 */
class ChangeUserPhotoTest extends TestCase
{
    use ImageUploadTrait;
    use UserFactoryTrait;

    protected array $fixtures = ['app.Users', 'app.AccountActivities'];

    private UsersTable $users;

    private InMemoryImageStorage $images;

    private ChangeUserPhoto $changePhoto;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createUser();
        /** @var \App\Model\Table\UsersTable $users */
        $users = $this->fetchTable('Users');
        $this->users = $users;
        $this->images = new InMemoryImageStorage();
        $this->changePhoto = new ChangeUserPhoto($this->users, $this->images, new ActivityLog());
    }

    protected function tearDown(): void
    {
        $this->deleteUploads();
        parent::tearDown();
    }

    public function testStoresASquareWebpAndPointsTheUserToIt(): void
    {
        $user = $this->createUser();
        $id = (string)$user->id;

        $this->changePhoto->execute($user->toArray(), $id, $this->upload('png', 300, 900));

        $fresh = $this->users->get($id);
        $this->assertSame('users' . DS . $id . DS . 'photo' . DS, $fresh->photo_dir);
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}\.webp$/', (string)$fresh->photo);
        $stored = $this->images->files[$fresh->photo_dir . $fresh->photo] ?? '';
        $info = (array)getimagesizefromstring($stored);
        $this->assertSame([256, 256, 'image/webp'], [$info[0] ?? null, $info[1] ?? null, $info['mime'] ?? null]);
        $activity = $this->fetchTable('AccountActivities')->find()->where(['user_id' => $id])->firstOrFail();
        $this->assertSame(ActivityLog::PHOTO_CHANGED, $activity->get('event'));
    }
}
