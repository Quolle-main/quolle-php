<?php

declare(strict_types=1);

namespace Quolle\Resource;

use Quolle\Client;

/**
 * Automations (`$quolle->automations`): a trigger, then emails, waits and
 * branches. Needs a full-access API key.
 *
 * An automation is `name`, `steps` (each `key`, `type`, `config`) and
 * `connections` (each `from`, `to`, and `type` for a condition's branch).
 * Step types: trigger, delay, send_email, condition, wait_for_event,
 * contact_update, contact_delete, add_to_topic, add_to_list, webhook.
 * Common configs:
 * - trigger: `['on' => 'event', 'eventName' => …]`, `['on' => 'list', 'listId' => …]`
 *   or `['on' => 'date', 'dateField' => …, 'offsetDays' => …]`
 * - send_email: `['template' => '<slug>', 'from' => 'Acme <hello@…>']`
 * - delay: `['duration' => '2d']`
 */
class Automations
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /** @return array<string,mixed> `automations` that aren't archived, with run counts, and `enrolledContacts`. */
    public function list(): array
    {
        return $this->client->request('GET', '/v1/automations');
    }

    /**
     * Create an automation. It starts as a draft: enable() turns it on.
     *
     * @param array<string,mixed> $params
     * @return array<string,mixed>
     */
    public function create(array $params): array
    {
        return $this->client->request('POST', '/v1/automations', $params);
    }

    /** @return array<string,mixed> An automation and its graph. */
    public function get(string $id): array
    {
        return $this->client->request('GET', '/v1/automations/' . rawurlencode($id));
    }

    /**
     * Change an automation. Runs in progress finish on the version they started on.
     *
     * @param array<string,mixed> $params
     * @return array<string,mixed>
     */
    public function update(string $id, array $params): array
    {
        return $this->client->request('PATCH', '/v1/automations/' . rawurlencode($id), $params);
    }

    /** Turn an automation on. For one that starts on an event, `event` is the name to send. @return array<string,mixed> */
    public function enable(string $id): array
    {
        return $this->client->request('POST', '/v1/automations/' . rawurlencode($id) . '/enable');
    }

    /** Turn an automation off. Runs already in progress finish. @return array<string,mixed> */
    public function disable(string $id): array
    {
        return $this->client->request('POST', '/v1/automations/' . rawurlencode($id) . '/disable');
    }

    /** Archive an automation and cancel its live runs. @return array<string,mixed> */
    public function archive(string $id): array
    {
        return $this->client->request('POST', '/v1/automations/' . rawurlencode($id) . '/archive');
    }

    /** Copy an automation, as a new draft. @return array<string,mixed> */
    public function duplicate(string $id): array
    {
        return $this->client->request('POST', '/v1/automations/' . rawurlencode($id) . '/duplicate');
    }

    /**
     * Runs and where each one is (default 50, at most 200).
     *
     * @param array{status?:string,limit?:int} $params
     * @return array<int,array<string,mixed>>
     */
    public function runs(string $id, array $params = []): array
    {
        return $this->client->request('GET', Client::withQuery('/v1/automations/' . rawurlencode($id) . '/runs', $params))['runs'] ?? [];
    }

    /** @return array<string,mixed> Results per step: how many reached it, and opens and clicks for emails. */
    public function stats(string $id): array
    {
        return $this->client->request('GET', '/v1/automations/' . rawurlencode($id) . '/stats');
    }

    /**
     * Run an automation for one contact (by `email` or `contactId`), optionally
     * sending to yourself (`sendToMe`).
     *
     * @param array{email?:string,contactId?:string,payload?:array<string,mixed>,events?:array<int,string>,sendToMe?:bool} $params
     * @return array<string,mixed>
     */
    public function test(string $id, array $params): array
    {
        return $this->client->request('POST', '/v1/automations/' . rawurlencode($id) . '/test', $params);
    }

    /** Stop one contact's run. @return array<string,mixed> */
    public function cancelRun(string $runId): array
    {
        return $this->client->request('POST', '/v1/automations/runs/' . rawurlencode($runId) . '/cancel');
    }
}
