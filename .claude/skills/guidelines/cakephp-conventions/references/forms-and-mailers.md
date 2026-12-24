# Forms and Mailers

A `Form` is input that does not go through the ORM (contact, search, settings). A `Mailer` builds an email. Use both instead of putting validation or mail code in a controller. When a form creates or edits a record, use the Table and Entity instead.

## Form class

A Form validates like a Table and does its work in `process()`, which runs only when validation passes. `process()` replaces `_execute()` from CakePHP 5.3; on 5.0 to 5.2 keep `_execute()` (same signature).

```php
<?php
declare(strict_types=1);

namespace App\Form;

use Cake\Form\Form;
use Cake\Form\Schema;
use Cake\Mailer\MailerAwareTrait;
use Cake\Validation\Validator;

class ContactForm extends Form
{
    use MailerAwareTrait;

    protected function _buildSchema(Schema $schema): Schema
    {
        return $schema
            ->addField('name', ['type' => 'string', 'length' => 255])
            ->addField('email', ['type' => 'string', 'length' => 255])
            ->addField('message', ['type' => 'text']);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->scalar('name')
            ->maxLength('name', 255)
            ->requirePresence('name')
            ->notEmptyString('name');

        $validator
            ->email('email')
            ->requirePresence('email')
            ->notEmptyString('email');

        $validator
            ->scalar('message')
            ->requirePresence('message')
            ->notEmptyString('message');

        return $validator;
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function process(array $data): bool
    {
        $this->getMailer('Contact')->send('contact', [$data]);

        return true;
    }
}
```

Rules:

- `MailerAwareTrait` plus a dedicated Mailer; no mail construction inside `process()`.
- `Form->create($form)` in a template works exactly as with an entity, and validation errors render by themselves.

## Mailer class

```php
<?php
declare(strict_types=1);

namespace App\Mailer;

use Cake\Mailer\Mailer;

class ContactMailer extends Mailer
{
    /**
     * @param array<string, mixed> $data
     */
    public function contact(array $data): void
    {
        $this
            ->setTo('info@example.com')
            ->setFrom($data['email'], $data['name'])
            ->setSubject('Contact: ' . $data['name'])
            ->setViewVars(['data' => $data])
            ->viewBuilder()
                ->setTemplate('contact');
    }
}
```

The email body is a template in `templates/email/html/contact.php` (and `templates/email/text/contact.php`). Escape every value with `h()`. Inline styles are acceptable in email templates only.

## Controller use

The controller only passes the request data in and responds:

```php
    public function contact(): ?\Cake\Http\Response
    {
        $contact = new \App\Form\ContactForm();

        if ($this->request->is('post')) {
            if ($contact->execute($this->request->getData())) {
                $this->Flash->success(__('Your message has been sent.'));

                return $this->redirect(['action' => 'contact']);
            }
            $this->Flash->error(__('The message could not be sent. Please try again.'));
        }

        $this->set(compact('contact'));

        return null;
    }
```

```php
<?= $this->Form->create($contact) ?>
    <?= $this->Form->control('name') ?>
    <?= $this->Form->control('email') ?>
    <?= $this->Form->control('message', ['type' => 'textarea', 'rows' => 6]) ?>
<?= $this->Form->button(__('Send')) ?>
<?= $this->Form->end() ?>
```

## Layering

A Mailer is called from a Form, a Command, a queue job or a UseCase, never from a Table. A save followed by an email is a UseCase; see `.claude/skills/guidelines/cakephp-mvc/SKILL.md`.

## Forbidden

```php
// Forbidden: building the email inline
protected function process(array $data): bool
{
    (new \Cake\Mailer\Mailer('default'))->setTo('x@example.com')->deliver($data['message']);

    return true;
}

// Forbidden on 5.3+: the deprecated hook name
protected function _execute(array $data): bool {}
```
