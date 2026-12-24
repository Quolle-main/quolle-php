<?php

declare(strict_types=1);

namespace Quolle\Resource;

use Quolle\Client;

/**
 * Send and manage emails.
 */
class Emails
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * Queue an email for immediate or scheduled delivery.
     *
     * Provide either `html` (with `subject`) or a `template` slug (with optional
     * `variables`). Pass `$idempotencyKey` to make retries safe.
     *
     * `type` is "transactional" (the default) or "marketing". Marketing mail
     * gets one-click unsubscribe headers and a footer link, and honours
     * unsubscribes; transactional mail never does.
     *
     * `cc` and `bcc` take an address or a list; `to`, `cc` and `bcc` together
     * take at most 50 (not on sendBatch). `replyTo` takes one address or up to
     * 10. `headers` adds up to 12 of your own email headers. `topicId` skips
     * contacts who opted out of that topic.
     *
     * @param array<string,mixed> $params  from, to, cc, bcc, subject, html, text,
     *                                      template, variables, replyTo, headers,
     *                                      topicId, scheduledAt, metadata,
     *                                      attachments, type
     * @return array<string,mixed> at least `id` and `message`
     * @throws \Quolle\QuolleException
     */
    public function send(array $params, ?string $idempotencyKey = null): array
    {
        $headers = $idempotencyKey ? ['Idempotency-Key' => $idempotencyKey] : [];
        return $this->client->request('POST', '/v1/emails/send', $params, $headers);
    }

    /**
     * Send up to 100 emails in one all-or-nothing request.
     *
     * @param array<int,array<string,mixed>> $emails
     * @return array<string,mixed> `{ queued: int, ids: string[] }`
     * @throws \Quolle\QuolleException
     */
    public function sendBatch(array $emails, ?string $idempotencyKey = null): array
    {
        $headers = $idempotencyKey ? ['Idempotency-Key' => $idempotencyKey] : [];
        return $this->client->request('POST', '/v1/emails/batch', ['emails' => $emails], $headers);
    }

    /**
     * Retrieve a single email by ID.
     *
     * @return array<string,mixed>
     * @throws \Quolle\QuolleException
     */
    public function get(string $id): array
    {
        $resp = $this->client->request('GET', '/v1/emails/' . rawurlencode($id));
        return $resp['email'] ?? $resp;
    }

    /**
     * Cancel a scheduled email that has not yet been sent.
     *
     * @return array<string,mixed>
     * @throws \Quolle\QuolleException
     */
    public function cancel(string $id): array
    {
        return $this->client->request('DELETE', '/v1/emails/' . rawurlencode($id) . '/cancel');
    }

    /**
     * Move a scheduled email to another time. `$scheduledAt` is ISO 8601 with an
     * offset or `Z`, or a DateTimeInterface. Same rules as scheduling: in the
     * future, at most 90 days ahead. Only a `scheduled` email can be moved.
     *
     * @param string|\DateTimeInterface $scheduledAt
     * @return array<string,mixed> `{ id, scheduledAt, status }`
     */
    public function reschedule(string $id, $scheduledAt): array
    {
        $when = $scheduledAt instanceof \DateTimeInterface ? $scheduledAt->format(\DateTimeInterface::ATOM) : $scheduledAt;
        return $this->client->request('PATCH', '/v1/emails/' . rawurlencode($id), ['scheduledAt' => $when]);
    }

    /**
     * What the email carried: `filename`, `contentType`, `size`. Quolle keeps the
     * record, not the files.
     *
     * @return array<int,array<string,mixed>>
     */
    public function attachments(string $id): array
    {
        return $this->client->request('GET', '/v1/emails/' . rawurlencode($id) . '/attachments')['attachments'] ?? [];
    }

    /**
     * A link that shows the email as sent, without account access. Lasts 24
     * hours unless `expiresInHours` (1-168) says otherwise, and can't be
     * withdrawn early.
     *
     * @param array{expiresInHours?:int} $params
     * @return array<string,mixed> `{ url, expiresAt }`
     */
    public function share(string $id, array $params = []): array
    {
        return $this->client->request('POST', '/v1/emails/' . rawurlencode($id) . '/share', $params);
    }
}
