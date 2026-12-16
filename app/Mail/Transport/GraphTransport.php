<?php

namespace App\Mail\Transport;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;

/**
 * Sends mail through Microsoft Graph as one fixed mailbox (no-reply@mivu.org).
 * The message's "from" is ignored, because Exchange rejects any other sender with 403.
 * Attachments are not supported yet.
 */
class GraphTransport extends AbstractTransport
{
    protected const MAX_ATTEMPTS = 4;

    protected const MAX_RETRY_WAIT_SECONDS = 30;

    public function __construct(
        protected string $tenantId,
        protected string $clientId,
        protected string $clientSecret,
        protected string $sender,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());

        $recipients = fn (array $addresses) => array_map(
            fn (Address $a) => ['emailAddress' => array_filter([
                'address' => $a->getAddress(),
                'name' => $a->getName() ?: null,
            ])],
            $addresses
        );

        $html = $email->getHtmlBody();
        $payload = [
            'message' => [
                'subject' => $email->getSubject() ?? '',
                'body' => [
                    'contentType' => $html ? 'HTML' : 'Text',
                    'content' => $html ?: (string) $email->getTextBody(),
                ],
                'toRecipients' => $recipients($email->getTo()),
                'ccRecipients' => $recipients($email->getCc()),
                'bccRecipients' => $recipients($email->getBcc()),
                'replyTo' => $recipients($email->getReplyTo()),
            ],
            'saveToSentItems' => false,
        ];

        $url = 'https://graph.microsoft.com/v1.0/users/'.rawurlencode($this->sender).'/sendMail';

        $attempt = 0;
        do {
            $response = Http::withToken($this->token())->acceptJson()->post($url, $payload);

            if ($response->status() === 401 && $attempt === 0) {
                Cache::forget($this->cacheKey()); // stale/revoked token: refetch once
            } elseif ($response->status() === 429) {
                $retryAfter = $response->header('Retry-After');
                $wait = is_numeric($retryAfter) ? (int) $retryAfter : 2 ** $attempt;
                sleep(min($wait, self::MAX_RETRY_WAIT_SECONDS));
            } else {
                break;
            }
        } while (++$attempt < self::MAX_ATTEMPTS);

        if ($response->status() !== 202) {
            $hint = match ($response->status()) {
                401 => 'token problem: check AZURE_TENANT_ID / AZURE_CLIENT_ID / AZURE_CLIENT_SECRET',
                403 => 'sender not allowed: must be '.$this->sender,
                429 => 'throttled by Graph after retries',
                default => 'unexpected response',
            };

            throw new RuntimeException("Graph sendMail failed ({$response->status()}: {$hint}): ".$response->body());
        }
    }

    /** Tokens last ~1 hour; cache for 55 minutes. Never log the token or secret. */
    protected function token(): string
    {
        return Cache::remember($this->cacheKey(), now()->addMinutes(55), function () {
            $response = Http::asForm()->post(
                "https://login.microsoftonline.com/{$this->tenantId}/oauth2/v2.0/token",
                [
                    'grant_type' => 'client_credentials',
                    'client_id' => $this->clientId,
                    'client_secret' => $this->clientSecret,
                    'scope' => 'https://graph.microsoft.com/.default',
                ]
            );

            if (! $response->successful() || ! $response->json('access_token')) {
                throw new RuntimeException('Graph token request failed: '.$response->body());
            }

            return $response->json('access_token');
        });
    }

    protected function cacheKey(): string
    {
        return 'graph_mail_token_'.$this->clientId;
    }

    public function __toString(): string
    {
        return 'graph';
    }
}
