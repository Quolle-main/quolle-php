<?php

declare(strict_types=1);

namespace Quolle\Resource;

use Quolle\Client;

/**
 * Marketing campaigns to a contact list (`$quolle->campaigns`); the API's
 * `/v1/broadcasts` routes. They need a marketing plan and an approved account.
 * Unsubscribed, bounced and complained addresses, and topic opt-outs, are left
 * out automatically. Needs a full-access API key.
 *
 * A campaign is `listId`, `from`, `subject` and `html`, with optional `name`,
 * `replyTo`, `topicId`, `segmentId` and `offerId` (a coupon offer: each
 * recipient gets their own code, shown where the message has `{{offerCode}}`).
 */
class Campaigns
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * Campaigns, newest first, with delivery and engagement counts (50 by
     * default; listPage() also gives `has_more`).
     *
     * @param array{limit?:int,after?:string,before?:string} $params
     * @return array<int,array<string,mixed>>
     */
    public function list(array $params = []): array
    {
        return $this->listPage($params)['broadcasts'] ?? [];
    }

    /**
     * One page: `broadcasts` and `has_more`. `limit` up to 100; pass the last id
     * as `after` for the next page.
     *
     * @param array{limit?:int,after?:string,before?:string} $params
     * @return array<string,mixed>
     */
    public function listPage(array $params = []): array
    {
        return $this->client->request('GET', Client::withQuery('/v1/broadcasts', $params));
    }

    /**
     * Save a campaign without sending it. Every field is optional (name, listId,
     * from, replyTo, subject, html, topicId, segmentId, templateId, offerId); send it
     * later with sendDraft(). get($id)['draft'] reads it back.
     *
     * @param array<string,mixed> $params
     * @param array{idempotency_key?:string} $options
     * @return array<string,mixed>
     */
    public function createDraft(array $params = [], array $options = []): array
    {
        $headers = isset($options['idempotency_key']) ? ['Idempotency-Key' => $options['idempotency_key']] : [];
        return $this->client->request('POST', '/v1/broadcasts/drafts', $params, $headers)['draft'] ?? [];
    }

    /**
     * Change a draft: only the fields given; null clears one. 409 once it isn't a draft.
     *
     * @param array<string,mixed> $params
     * @return array<string,mixed>
     */
    public function updateDraft(string $id, array $params): array
    {
        return $this->client->request('PATCH', '/v1/broadcasts/' . rawurlencode($id), $params)['draft'] ?? [];
    }

    /** Copy any campaign, sent or not, into a new draft. @return array<string,mixed> */
    public function duplicate(string $id): array
    {
        return $this->client->request('POST', '/v1/broadcasts/' . rawurlencode($id) . '/duplicate')['draft'] ?? [];
    }

    /**
     * Delete a draft. A campaign that was scheduled or sent keeps its history
     * (409); cancel it instead.
     *
     * @return array<string,mixed> `{ id, deleted }`
     */
    public function deleteDraft(string $id): array
    {
        return $this->client->request('DELETE', '/v1/broadcasts/' . rawurlencode($id));
    }

    /**
     * Send a draft now, or at `scheduledAt`. Same checks as create(); an
     * incomplete draft gets 400 naming the missing `fields` and stays a draft.
     *
     * @param array{scheduledAt?:string} $params
     * @param array{idempotency_key?:string} $options
     * @return array<string,mixed>
     */
    public function sendDraft(string $id, array $params = [], array $options = []): array
    {
        $headers = isset($options['idempotency_key']) ? ['Idempotency-Key' => $options['idempotency_key']] : [];
        return $this->client->request('POST', '/v1/broadcasts/' . rawurlencode($id) . '/send', $params, $headers);
    }

    /**
     * Send a campaign now, or at `scheduledAt` (ISO 8601). `templateId` records
     * the saved template it started from (see fromTemplate()); the `html` passed
     * is what's sent. Pass an idempotency key so a retried call can't send it twice.
     *
     * @param array<string,mixed> $params
     * @param array{idempotency_key?:string} $options
     * @return array<string,mixed>
     */
    public function create(array $params, array $options = []): array
    {
        $headers = isset($options['idempotency_key']) ? ['Idempotency-Key' => $options['idempotency_key']] : [];
        return $this->client->request('POST', '/v1/broadcasts', $params, $headers);
    }

    /**
     * One campaign with its `stats`, `dispatch` and per-recipient activity.
     * `hold` (also on list()) says why a campaign is held, or why a due scheduled
     * one is waiting: `['code', 'message', 'resumable']`, else null.
     * `sourceTemplate` is the saved template it started from, if any. `offer`
     * is its coupon offer and `revenue` what it earned (`purchases`, `buyers`,
     * `revenue` per currency, `conversionRate`, ...).
     *
     * @return array<string,mixed>
     */
    public function get(string $id): array
    {
        return $this->client->request('GET', '/v1/broadcasts/' . rawurlencode($id));
    }

    /** Cancel a draft, scheduled, sending or held campaign. `stopped` is how many won't be mailed. @return array<string,mixed> */
    public function cancel(string $id): array
    {
        return $this->client->request('POST', '/v1/broadcasts/' . rawurlencode($id) . '/cancel');
    }

    /**
     * Send the rest of a campaign your account stopped part-way (`hold['resumable']`):
     * once the marketing plan is paid or upgraded, or the sending domain verifies
     * again. The plan, limits and domain are checked again for everyone still
     * waiting; if one still stands this throws QuolleException with that
     * `$errorCode` (e.g. `subscription_past_due`). A campaign Quolle held throws
     * 403: contact support, or cancel it.
     *
     * @return array{message:string,remaining:int}
     */
    public function resume(string $id): array
    {
        /** @var array{message:string,remaining:int} */
        return $this->client->request('POST', '/v1/broadcasts/' . rawurlencode($id) . '/resume');
    }

    /** @return array<string,mixed> Which links readers clicked, most clicked first: `links`, `people`, `clicks`, `since`. */
    public function links(string $id): array
    {
        return $this->client->request('GET', '/v1/broadcasts/' . rawurlencode($id) . '/links');
    }

    /**
     * The campaign report as file bytes: a PDF, or an Excel workbook
     * (`['format' => 'xlsx']`) that adds every recipient (up to 50,000). Times in
     * `tz` (IANA, default Africa/Lagos). Limited to 30 reports an hour per account.
     *
     *     file_put_contents('report.pdf', $quolle->campaigns->report($id));
     *
     * @param array{format?:string,tz?:string} $params
     */
    public function report(string $id, array $params = []): string
    {
        return $this->client->call('GET', '/v1/broadcasts/' . rawurlencode($id) . '/report', [
            'query' => $params,
            'response' => 'bytes',
        ]);
    }

    /**
     * A saved template's subject and HTML (layout included), to start a campaign
     * from. `unknownFields` lists merge tags no contact has. Pass its
     * `templateId` to create() to record where it came from.
     *
     * @return array<string,mixed>
     */
    public function fromTemplate(string $templateId): array
    {
        return $this->client->request('GET', '/v1/broadcasts/from-template/' . rawurlencode($templateId));
    }

    /**
     * Check a campaign before sending: `ok`, and `issues` such as an
     * unverified From domain or an unknown merge tag.
     *
     * @param array<string,mixed> $params
     * @return array<string,mixed>
     */
    public function preflight(array $params): array
    {
        return $this->client->request('POST', '/v1/broadcasts/preflight', $params);
    }

    /**
     * How many people a campaign would actually reach (`recipientCount`, `sample`).
     *
     * @param array{listId:string,topicId?:string|null,segmentId?:string|null} $params
     * @return array<string,mixed>
     */
    public function preview(array $params): array
    {
        return $this->client->request('POST', '/v1/broadcasts/preview', $params);
    }

    /**
     * Send one test copy to `to` (an address on your account or team).
     *
     * @param array<string,mixed> $params The campaign, plus `to`.
     * @return array<string,mixed>
     */
    public function test(array $params): array
    {
        return $this->client->request('POST', '/v1/broadcasts/test', $params);
    }

    /**
     * A campaign's `recipients`, filtered (`all`, `delivered`, `opened`,
     * `not_opened`, `clicked`, `bounced`, `unsubscribed`, `skipped`) and paged
     * (default 100, at most 500).
     *
     * @param array{filter?:string,q?:string,cursor?:string,limit?:int} $params
     * @return array<string,mixed>
     */
    public function recipients(string $id, array $params = []): array
    {
        return $this->client->request('GET', Client::withQuery('/v1/broadcasts/' . rawurlencode($id) . '/recipients', $params));
    }

    /** @return array<string,mixed> One recipient's activity on a campaign. */
    public function recipient(string $id, string $recipientId): array
    {
        return $this->client->request('GET', '/v1/broadcasts/' . rawurlencode($id) . '/recipients/' . rawurlencode($recipientId));
    }

    /**
     * A campaign's recipients as CSV text, e.g. `['filter' => 'not_opened']` for a resend list.
     *
     * @param array{filter?:string} $params
     */
    public function exportRecipients(string $id, array $params = []): string
    {
        return $this->client->call('GET', '/v1/broadcasts/' . rawurlencode($id) . '/recipients/export', [
            'query' => $params,
            'response' => 'text',
        ]);
    }

    /**
     * When your marketing mail gets opened, by day and hour, to choose a send time.
     *
     * @param array{campaignId?:string,days?:int,tz?:string} $params
     * @return array<string,mixed>
     */
    public function sendTimeInsights(array $params = []): array
    {
        return $this->client->request('GET', Client::withQuery('/v1/broadcasts/insights/send-time', $params));
    }

    /** @return array<string,mixed> Marketing plan, contact and monthly send usage. */
    public function planUsage(): array
    {
        return $this->client->request('GET', '/v1/broadcasts/plan/usage');
    }
}
