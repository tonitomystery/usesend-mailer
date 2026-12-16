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

$mailer = new Mailer(new UseSendTransport([
    'api_key' => 'us_xxx',
    'endpoint' => 'https://app.usesend.com',
]));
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
    'transport' => new \Amaristany\UseSend\UseSendTransport($params['usesend']),
],
```

`Yii::$app->mailer->compose(...)->send()` keeps working unchanged.

## What is sent

`from`, `to`, `cc`, `bcc`, `replyTo`, `subject`, `html`, `text` and `attachments` (base64) are posted to `POST {endpoint}/api/v1/emails`. Empty fields are omitted. A non-2xx response throws `Symfony\Component\Mailer\Exception\TransportException`. The useSend `emailId` becomes the message id of the `SentMessage`.

The `endpoint` is the useSend root, **without** `/api/v1`.

## Configuration

```php
new UseSendTransport([
    'api_key' => 'us_xxx',                       // required
    'endpoint' => 'https://usesend.example.com', // required, without /api/v1
    'http' => [
        'connect_timeout' => 5, // seconds to wait for the connection (default 5)
        'timeout' => 30,        // total seconds for the request (default 30)
    ],
]);
```

A missing `api_key` or `endpoint` throws `InvalidArgumentException`. Keep `connect_timeout` low so a fallback kicks in fast when useSend is unreachable; raise `timeout` for large attachments.

## Fallback to another transport

Use Symfony's `FailoverTransport` to try useSend first and another transport (e.g. SES SMTP) only when useSend fails:

```php
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mailer\Transport\FailoverTransport;

$transport = new FailoverTransport([
    new UseSendTransport(['api_key' => $key, 'endpoint' => $url, 'http' => ['connect_timeout' => 5]]),
    Transport::fromDsn('smtp://USER:PASS@email-smtp.us-east-1.amazonaws.com:587'),
]);
```

A low `connect_timeout` makes the switch fast when useSend is down. After a failure, `FailoverTransport` skips useSend for 60 seconds and then tries it again.

## Upgrading from 1.x

`new UseSendTransport($key, $url)` becomes `new UseSendTransport(['api_key' => $key, 'endpoint' => $url])`.

## Tests

```bash
composer install
composer test
```

## License

MIT
