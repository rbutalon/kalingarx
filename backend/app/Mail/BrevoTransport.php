<?php

namespace App\Mail;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;

class BrevoTransport extends AbstractTransport
{
    public function __construct(private array $config)
    {
        parent::__construct();
    }

    public function __toString(): string
    {
        return 'brevo';
    }

    protected function doSend(SentMessage $message): void
    {
        if (empty($this->config['key']) || empty($this->config['from']['address'])) {
            throw new TransportException('Set BREVO_API_KEY and BREVO_SENDER_EMAIL in the backend environment.');
        }

        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $address = static fn (Address $value) => array_filter(['email' => $value->getAddress(), 'name' => $value->getName()]);
        $payload = array_filter([
            'sender' => $address($email->getFrom()[0]),
            'to' => array_map($address, $email->getTo()),
            'cc' => array_map($address, $email->getCc()),
            'bcc' => array_map($address, $email->getBcc()),
            'replyTo' => $email->getReplyTo() ? $address($email->getReplyTo()[0]) : null,
            'subject' => $email->getSubject(),
            'htmlContent' => $email->getHtmlBody(),
            'textContent' => $email->getTextBody(),
        ], static fn ($value) => $value !== null && $value !== []);

        $response = Http::acceptJson()->withHeaders(['api-key' => $this->config['key']])
            ->withoutRedirecting()->timeout(max(1, $this->config['timeout']))
            ->post('https://api.brevo.com/v3/smtp/email', $payload);

        if (! $response->successful()) {
            throw new TransportException('Brevo rejected the email (HTTP '.$response->status().').');
        }
        if ($id = $response->json('messageId')) {
            $message->setMessageId(trim($id, '<>'));
        }
    }
}
