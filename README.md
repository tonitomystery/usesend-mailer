# amaristany/usesend-mailer

[Symfony Mailer](https://symfony.com/doc/current/mailer.html) transport that sends email through the [useSend](https://usesend.com) HTTP API instead of SMTP.

Works anywhere `symfony/mailer` is used: Symfony, Yii2 (`yiisoft/yii2-symfonymailer`) or plain PHP. Supports self-hosted useSend.

## Install

```bash
composer require amaristany/usesend-mailer
```

## Usage

### Plain PHP / Symfony

```php
use Amaristany\UseSend\UseSendTransport;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mime\Email;

$mailer = new Mailer(new UseSendTransport('us_xxx', 'https://app.usesend.com'));
$mailer->send((new Email())
    ->from('no-reply@example.com')
    ->to('user@example.com')
    ->subject('Hello')
    ->html('<p>Hello</p>'));
```

### Yii2

```php
// config/web.php
'mailer' => [
    'class' => \yii\symfonymailer\Mailer::class,
    'transport' => !empty($params['usesend_key'])
        ? new \Amaristany\UseSend\UseSendTransport($params['usesend_key'], $params['usesend_url'])
        : ['dsn' => $params['dsn_email']], // fallback to SMTP
],
```

`Yii::$app->mailer->compose(...)->send()` keeps working unchanged.

## What is sent

`from`, `to`, `cc`, `bcc`, `replyTo`, `subject`, `html`, `text` and `attachments` (base64) are posted to `POST {baseUrl}/api/v1/emails`. Empty fields are omitted. A non-2xx response throws `Symfony\Component\Mailer\Exception\TransportException`. The useSend `emailId` becomes the message id of the `SentMessage`.

The base URL is the useSend root, **without** `/api/v1`.

## Tests

```bash
composer install
composer test
```

## License

MIT
