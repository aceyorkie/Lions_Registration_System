<?php

namespace App\Mail\Transports;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\MessageConverter;

class BrevoApiTransport extends AbstractTransport
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $endpoint = 'https://api.brevo.com/v3/smtp/email',
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        if (trim($this->apiKey) === '') {
            throw new RuntimeException('BREVO_API_KEY is not configured.');
        }

        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $payload = $this->buildPayload($email);

        $response = Http::withHeaders([
            'api-key' => $this->apiKey,
            'Accept' => 'application/json',
        ])->timeout(20)->post($this->endpoint, $payload);

        if ($response->failed()) {
            $errorDetail = $response->json('message') ?? $response->body();

            throw new TransportException(
                sprintf('Brevo API request failed (%d): %s', $response->status(), $errorDetail)
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPayload(Email $email): array
    {
        $from = $email->getFrom()[0] ?? null;
        $sender = $from instanceof Address
            ? array_filter(['email' => $from->getAddress(), 'name' => $from->getName() ?: null])
            : array_filter([
                'email' => (string) config('mail.from.address'),
                'name' => (string) config('mail.from.name') ?: null,
            ]);

        $mapAddresses = static fn (array $addresses): array => array_values(array_map(
            static fn (Address $address): array => array_filter([
                'email' => $address->getAddress(),
                'name' => $address->getName() ?: null,
            ]),
            $addresses,
        ));

        $payload = [
            'sender' => $sender,
            'to' => $mapAddresses($email->getTo()),
            'subject' => (string) $email->getSubject(),
        ];

        $cc = $mapAddresses($email->getCc());
        if ($cc !== []) {
            $payload['cc'] = $cc;
        }

        $bcc = $mapAddresses($email->getBcc());
        if ($bcc !== []) {
            $payload['bcc'] = $bcc;
        }

        $replyTo = $email->getReplyTo()[0] ?? null;
        if ($replyTo instanceof Address) {
            $payload['replyTo'] = array_filter([
                'email' => $replyTo->getAddress(),
                'name' => $replyTo->getName() ?: null,
            ]);
        }

        $html = $email->getHtmlBody();
        $attachments = [];
        $seenAttachmentNames = [];

        foreach ($email->getAttachments() as $attachment) {
            $filename = $attachment->getFilename() ?: 'attachment';

            if ($attachment->getDisposition() === 'inline') {
                if (! is_string($html) || $html === '' || ! $attachment->hasContentId()) {
                    continue;
                }

                $cidReference = 'cid:'.$attachment->getContentId();
                if (! str_contains($html, $cidReference)) {
                    continue;
                }

                $html = str_replace($cidReference, 'cid:'.$filename, $html);

                if (isset($seenAttachmentNames[$filename])) {
                    continue;
                }

                $seenAttachmentNames[$filename] = true;
                $attachments[] = [
                    'name' => $filename,
                    'content' => base64_encode($attachment->getBody()),
                ];

                continue;
            }

            if (isset($seenAttachmentNames[$filename])) {
                continue;
            }

            $seenAttachmentNames[$filename] = true;
            $attachments[] = [
                'name' => $filename,
                'content' => base64_encode($attachment->getBody()),
            ];
        }

        if (is_string($html) && $html !== '') {
            $payload['htmlContent'] = $html;
        }

        $text = $email->getTextBody();
        if (is_string($text) && $text !== '') {
            $payload['textContent'] = $text;
        }

        if ($attachments !== []) {
            $payload['attachment'] = $attachments;
        }

        return $payload;
    }

    public function __toString(): string
    {
        return 'brevo';
    }
}
