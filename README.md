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
    'transport' => new \Amaristany\UseSend\UseSendTransport($params['usesend_key'], $params['usesend_url']),
],
```

`Yii::$app->mailer->compose(...)->send()` keeps working unchanged.

## What is sent

`from`, `to`, `cc`, `bcc`, `replyTo`, `subject`, `html`, `text` and `attachments` (base64) are posted to `POST {baseUrl}/api/v1/emails`. Empty fields are omitted. A non-2xx response throws `Symfony\Component\Mailer\Exception\TransportException`. The useSend `emailId` becomes the message id of the `SentMessage`.

The base URL is the useSend root, **without** `/api/v1`.

## Timeouts

```php
new UseSendTransport($key, $url, connectTimeout: 5, timeout: 30); // defaults
```

- `connectTimeout`: seconds to wait for the connection. If useSend is unreachable, the transport fails after this time.
- `timeout`: total seconds for the request. Raise it if you send large attachments.

## Fallback to another transport

Use Symfony's `FailoverTransport` to try useSend first and another transport (e.g. SES SMTP) only when useSend fails:

```php
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mailer\Transport\FailoverTransport;

$transport = new FailoverTransport([
    new UseSendTransport($key, $url, connectTimeout: 5),
    Transport::fromDsn('smtp://USER:PASS@email-smtp.us-east-1.amazonaws.com:587'),
]);
```

A low `connectTimeout` makes the switch fast when useSend is down. After a failure, `FailoverTransport` skips useSend for 60 seconds and then tries it again.

## Tests

```bash
composer install
composer test
```

## License

MIT
