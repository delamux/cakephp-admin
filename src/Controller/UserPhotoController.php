<?php
declare(strict_types=1);

namespace App\Controller;

use App\Domain\Users\PhotoRejected;
use App\UseCase\Users\ChangeUserPhoto;
use App\UseCase\Users\OpenUserPhoto;
use App\UseCase\Users\RemoveUserPhoto;
use Cake\Core\Configure;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use Psr\Http\Message\UploadedFileInterface;

/**
 * User photo: upload / remove (own from the profile, others' from the user edit page) and serve it
 * (private storage: only to signed-in users). Rules in App\UseCase\Users (ChangeUserPhoto,
 * RemoveUserPhoto, OpenUserPhoto); a refusal arrives as App\Domain\Users\PhotoRejected.
 * Any signed-in role reaches these actions (system rule in config/permissions.php); who may change
 * whose photo is decided by the use case.
 *
 * @property \Authentication\Controller\Component\AuthenticationComponent $Authentication
 */
class UserPhotoController extends AppController
{
    /**
     * @return void
     */
    public function initialize(): void
    {
        parent::initialize();
        // Same config CakeDC/Users loads in its controllers, for setIdentity() after an own change
        $config = (array)Configure::read('Auth.AuthenticationComponent');
        unset($config['config'], $config['load']);
        $this->loadComponent('Authentication.Authentication', $config);
    }

    /**
     * @param \App\UseCase\Users\ChangeUserPhoto $changePhoto Use case.
     * @param string|null $id User (default: own).
     * @return \Cake\Http\Response|null
     */
    public function update(ChangeUserPhoto $changePhoto, ?string $id = null): ?Response
    {
        $this->request->allowMethod(['post', 'put']);
        $id ??= $this->ownId();
        $file = $this->request->getData('photo');
        $error = null;
        try {
            $changePhoto->execute($this->identity(), $id, $file instanceof UploadedFileInterface ? $file : null);
        } catch (PhotoRejected $e) {
            $error = $e->getMessage();
        }

        return $this->back($id, $error, __('Photo updated.'));
    }

    /**
     * @param \App\UseCase\Users\RemoveUserPhoto $removePhoto Use case.
     * @param string|null $id User (default: own).
     * @return \Cake\Http\Response|null
     */
    public function delete(RemoveUserPhoto $removePhoto, ?string $id = null): ?Response
    {
        $this->request->allowMethod(['post', 'delete']);
        $id ??= $this->ownId();
        $error = null;
        try {
            $removePhoto->execute($this->identity(), $id);
        } catch (PhotoRejected $e) {
            $error = $e->getMessage();
        }

        return $this->back($id, $error, __('Photo removed.'));
    }

    /**
     * The image (WebP). URLs carry `?v=<file name>` (App\View\Helper\UserPhotoHelper), so it can be
     * cached for long: a new photo is a new URL.
     *
     * @param \App\UseCase\Users\OpenUserPhoto $openPhoto Use case.
     * @param string $id User.
     * @return \Cake\Http\Response
     */
    public function show(OpenUserPhoto $openPhoto, string $id): Response
    {
        $photo = $openPhoto->execute($id);
        if ($photo === null) {
            throw new NotFoundException();
        }

        $response = $this->response
            ->withBody($photo)
            ->withType('webp')
            ->withHeader('Cache-Control', 'private, max-age=31536000, immutable');
        $size = $photo->getSize();

        return $size === null ? $response : $response->withHeader('Content-Length', (string)$size);
    }

    /**
     * @return \ArrayAccess<string, mixed>|array<string, mixed>
     */
    private function identity(): mixed
    {
        return $this->request->getAttribute('identity')?->getOriginalData() ?? [];
    }

    /**
     * @return string
     */
    private function ownId(): string
    {
        return (string)($this->identity()['id'] ?? '');
    }

    /**
     * @param string $id User.
     * @param string|null $error Error, null on success.
     * @param string $success Success message.
     * @return \Cake\Http\Response|null
     */
    private function back(string $id, ?string $error, string $success): ?Response
    {
        $error === null ? $this->Flash->success($success) : $this->Flash->error($error);
        if ($id !== $this->ownId()) {
            return $this->redirect(['plugin' => 'CakeDC/Users', 'controller' => 'Users', 'action' => 'edit', $id]);
        }
        if ($error === null) {
            // The session keeps the whole user: refresh it so the new photo shows everywhere
            $users = $this->fetchTable((string)Configure::read('Users.table', 'Users'));
            $this->Authentication->setIdentity($users->get($id));
        }

        return $this->redirect(['plugin' => 'CakeDC/Users', 'controller' => 'Users', 'action' => 'profile']);
    }
}
