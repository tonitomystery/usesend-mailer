<?php

namespace Amaristany\UseSend\Tests;

use Amaristany\UseSend\UseSendTransport;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

class UseSendTransportTest extends TestCase
{
    public function testPayloadMapsEmailToUseSendFields(): void
    {
        $email = (new Email())
            ->from(new Address('no-reply@example.com', 'Example Inc'))
            ->to('a@example.com', new Address('b@example.com', 'Bea'))
            ->bcc('audit@example.com')
            ->subject('Hello')
            ->html('<p>Hello</p>')
            ->attach('PDFDATA', 'invoice.pdf', 'application/pdf');

        $transport = new UseSendTransport(['api_key' => 'key', 'endpoint' => 'https://mail.example.com/']);
        $payload = $transport->buildPayload($email, Envelope::create($email));

        $this->assertSame('Example Inc <no-reply@example.com>', $payload['from']);
        $this->assertSame(['a@example.com', 'Bea <b@example.com>'], $payload['to']);
        $this->assertSame(['audit@example.com'], $payload['bcc']);
        $this->assertSame('Hello', $payload['subject']);
        $this->assertSame('<p>Hello</p>', $payload['html']);
        $this->assertSame([['filename' => 'invoice.pdf', 'content' => base64_encode('PDFDATA')]], $payload['attachments']);
        // Empty fields are not sent
        $this->assertArrayNotHasKey('cc', $payload);
        $this->assertArrayNotHasKey('text', $payload);
        $this->assertSame('usesend+api://mail.example.com', (string) $transport);
    }

    public function testUnreachableHostFailsWithinConnectTimeout(): void
    {
        // 10.255.255.1 is non-routable: the connection hangs until the connect timeout
        $transport = new UseSendTransport(['api_key' => 'key', 'endpoint' => 'http://10.255.255.1', 'http' => ['connect_timeout' => 1]]);
        $email = (new Email())->from('a@example.com')->to('b@example.com')->subject('t')->text('t');

        $start = microtime(true);
        try {
            $transport->send($email);
            $this->fail('Expected TransportException');
        } catch (TransportException) {
            $this->assertLessThan(5, microtime(true) - $start);
        }
    }

    public function testMissingConfigIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new UseSendTransport(['api_key' => 'key']);
    }
}
