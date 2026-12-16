<?php

namespace Amaristany\UseSend;

use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\MessageConverter;

/**
 * Symfony Mailer transport that sends through the useSend HTTP API instead of SMTP.
 */
class UseSendTransport extends AbstractTransport
{
    /**
     * @param string $apiKey  useSend API key
     * @param string $baseUrl useSend base URL, without /api/v1 (e.g. https://app.usesend.com)
     * @param int $connectTimeout seconds to wait for the connection; keep it low so a FailoverTransport switches fast
     * @param int $timeout total seconds for the request (large attachments need more)
     */
    public function __construct(
        private string $apiKey,
        private string $baseUrl,
        private int $connectTimeout = 5,
        private int $timeout = 30,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $payload = $this->buildPayload($email, $message->getEnvelope());

        $ch = curl_init(rtrim($this->baseUrl, '/') . '/api/v1/emails');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => $this->connectTimeout,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->apiKey,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        ]);
        $body = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            throw new TransportException('useSend: ' . $error);
        }
        if ($status >= 300) {
            throw new TransportException("useSend HTTP {$status}: {$body}");
        }

        $emailId = json_decode($body, true)['emailId'] ?? null;
        if ($emailId) {
            $message->setMessageId($emailId);
        }
    }

    /**
     * Maps a Symfony Email to the useSend POST /api/v1/emails body.
     */
    public function buildPayload(Email $email, Envelope $envelope): array
    {
        $payload = [
            'from' => $this->format($email->getFrom()[0] ?? $envelope->getSender()),
            'to' => array_map([$this, 'format'], $email->getTo()),
            'cc' => array_map([$this, 'format'], $email->getCc()),
            'bcc' => array_map([$this, 'format'], $email->getBcc()),
            'replyTo' => array_map([$this, 'format'], $email->getReplyTo()),
            'subject' => $email->getSubject(),
            'html' => $email->getHtmlBody(),
            'text' => $email->getTextBody(),
            'attachments' => array_map(fn($part) => [
                'filename' => $part->getFilename() ?? 'attachment',
                'content' => base64_encode($part->getBody()),
            ], $email->getAttachments()),
        ];

        // useSend rejects empty fields, so only the ones with a value are sent
        return array_filter($payload, fn($value) => $value !== null && $value !== '' && $value !== []);
    }

    private function format(Address $address): string
    {
        if ($address->getName() === '') {
            return $address->getAddress();
        }
        return sprintf('%s <%s>', $address->getName(), $address->getAddress());
    }

    public function __toString(): string
    {
        return 'usesend+api://' . (parse_url($this->baseUrl, PHP_URL_HOST) ?: $this->baseUrl);
    }
}
