<?php

declare(strict_types=1);

namespace Quolle\Resource;

use Quolle\Client;

/**
 * Saved audience rules (`$quolle->segments`). Use one in a campaign with
 * `segmentId`. Needs a full-access API key.
 */
class Segments
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /** @return array<int,array<string,mixed>> Every segment, with how many `contacts` it matches now. */
    public function list(): array
    {
        return $this->client->request('GET', '/v1/segments')['segments'] ?? [];
    }

    /**
     * @param array<string,mixed> $rule
     * @return array<string,mixed>
     */
    public function create(string $name, array $rule): array
    {
        return $this->client->request('POST', '/v1/segments', ['name' => $name, 'rule' => $rule]);
    }

    /**
     * @param array<string,mixed> $rule
     * @return array<string,mixed>
     */
    public function update(string $id, string $name, array $rule): array
    {
        return $this->client->request('PUT', '/v1/segments/' . rawurlencode($id), ['name' => $name, 'rule' => $rule]);
    }

    /** @return array<string,mixed> */
    public function remove(string $id): array
    {
        return $this->client->request('DELETE', '/v1/segments/' . rawurlencode($id));
    }

    /** @return array<string,mixed> The fields a rule can test, including your contacts' custom fields. */
    public function fields(): array
    {
        return $this->client->request('GET', '/v1/segments/fields');
    }

    /**
     * How many contacts a rule would match (`total`, `sample`), without saving it.
     *
     * @param array<string,mixed> $rule
     * @return array<string,mixed>
     */
    public function preview(array $rule): array
    {
        return $this->client->request('POST', '/v1/segments/preview', ['rule' => $rule]);
    }

    /**
     * The contacts a segment matches now: `total` and `contacts` (default 100, at most 500).
     *
     * @param array{limit?:int} $params
     * @return array<string,mixed>
     */
    public function contacts(string $id, array $params = []): array
    {
        return $this->client->request('GET', Client::withQuery('/v1/segments/' . rawurlencode($id) . '/contacts', $params));
    }
}
