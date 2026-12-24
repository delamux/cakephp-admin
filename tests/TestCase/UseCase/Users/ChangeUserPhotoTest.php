<?php
declare(strict_types=1);

namespace App\Test\TestCase\UseCase\Users;

use App\Account\ActivityLog;
use App\Domain\Users\PhotoRejected;
use App\Model\Table\UsersTable;
use App\Test\TestCase\Fake\InMemoryImageStorage;
use App\Test\TestCase\ImageUploadTrait;
use App\Test\TestCase\UserFactoryTrait;
use App\UseCase\Port\ImageStorageFailed;
use App\UseCase\Users\ChangeUserPhoto;
use Cake\Event\EventInterface;
use Cake\TestSuite\TestCase;
use Laminas\Diactoros\UploadedFile;
use RuntimeException;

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

    public function testAUserCannotChangeSomeoneElsesPhoto(): void
    {
        $user = $this->createUser();
        $other = $this->createUser();

        $this->assertRejected(
            'You cannot change the photo of this user.',
            fn() => $this->changePhoto->execute($user->toArray(), (string)$other->id, $this->upload()),
        );
    }

    public function testAFileIsRequired(): void
    {
        $user = $this->createUser();
        $none = new UploadedFile('', 0, UPLOAD_ERR_NO_FILE);

        $this->assertRejected('Choose a photo first.', fn() => $this->changePhoto->execute($user->toArray(), (string)$user->id, null));
        $this->assertRejected('Choose a photo first.', fn() => $this->changePhoto->execute($user->toArray(), (string)$user->id, $none));
    }

    public function testOnlyRealImagesAreAccepted(): void
    {
        $user = $this->createUser();
        $script = $this->fileUpload('<?php echo "hi";', 'shell.jpg', 'image/jpeg');

        $this->assertRejected(
            'The photo must be a JPEG, PNG or WebP image.',
            fn() => $this->changePhoto->execute($user->toArray(), (string)$user->id, $script),
        );
        $this->assertNull($this->users->get((string)$user->id)->photo);
    }

    public function testReplacingDeletesThePreviousFileOnceTheNewOneIsSaved(): void
    {
        $user = $this->createUser();
        $id = (string)$user->id;
        $this->changePhoto->execute($user->toArray(), $id, $this->upload());
        $first = $this->storedKey($id);

        $this->changePhoto->execute($user->toArray(), $id, $this->upload('png'));

        $second = $this->storedKey($id);
        $this->assertNotSame($first, $second);
        $this->assertSame([$second], array_keys($this->images->files));
    }

    public function testAFailedSaveDeletesTheNewFileAndKeepsThePreviousPhoto(): void
    {
        $user = $this->createUser();
        $id = (string)$user->id;
        $this->changePhoto->execute($user->toArray(), $id, $this->upload());
        $first = $this->storedKey($id);
        $this->users->getEventManager()->on('Model.beforeSave', function (EventInterface $event): void {
            $event->stopPropagation();
            $event->setResult(false);
        });

        try {
            $this->changePhoto->execute($user->toArray(), $id, $this->upload('png'));
            $this->fail('Expected PhotoRejected');
        } catch (PhotoRejected $e) {
            $this->assertSame('The photo could not be saved. Try again.', $e->getMessage());
        }

        $this->assertSame($first, $this->storedKey($id), 'Record unchanged');
        $this->assertSame([$first], array_keys($this->images->files), 'New file gone, previous kept');
    }

    public function testAStorageFailureLeavesTheUserUnchanged(): void
    {
        $user = $this->createUser();
        $this->images->failOnStore = true;

        $this->assertRejected(
            'The photo could not be saved. Try again.',
            fn() => $this->changePhoto->execute($user->toArray(), (string)$user->id, $this->upload()),
        );
        $this->assertNull($this->users->get((string)$user->id)->photo);
    }

    public function testAcceptsAWebpPhoto(): void
    {
        $user = $this->createUser();

        $this->changePhoto->execute($user->toArray(), (string)$user->id, $this->upload('webp'));

        $this->assertCount(1, $this->images->files);
    }

    public function testRejectsAnImageThatCannotBeDecoded(): void
    {
        $user = $this->createUser();

        $this->assertRejected(
            'The photo must be a JPEG, PNG or WebP image.',
            fn() => $this->changePhoto->execute($user->toArray(), (string)$user->id, $this->truncatedPng()),
        );
    }

    public function testKeepsTheStorageFailureAsTheCause(): void
    {
        $user = $this->createUser();
        $this->images->failOnStore = true;

        try {
            $this->changePhoto->execute($user->toArray(), (string)$user->id, $this->upload());
            $this->fail('Expected PhotoRejected');
        } catch (PhotoRejected $e) {
            $this->assertInstanceOf(ImageStorageFailed::class, $e->getPrevious());
        }
    }

    public function testDeletesTheNewFileWhenSavingThrows(): void
    {
        $user = $this->createUser();
        $this->users->getEventManager()->on('Model.beforeSave', function (): void {
            throw new RuntimeException('Database down');
        });

        try {
            $this->changePhoto->execute($user->toArray(), (string)$user->id, $this->upload());
            $this->fail('Expected the save error');
        } catch (RuntimeException $e) {
            $this->assertSame('Database down', $e->getMessage());
        }
        $this->assertSame([], $this->images->files);
    }

    private function storedKey(string $id): string
    {
        $user = $this->users->get($id);

        return $user->photo_dir . $user->photo;
    }

    private function assertRejected(string $message, callable $change): void
    {
        try {
            $change();
            $this->fail('Expected PhotoRejected');
        } catch (PhotoRejected $e) {
            $this->assertSame($message, $e->getMessage());
        }
        $this->assertSame([], $this->images->files, 'Nothing stored');
    }
}
