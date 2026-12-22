<?php

declare(strict_types=1);

namespace Quolle\Resource;

use Quolle\Client;

/**
 * Addresses and domains you never want to mail (`$quolle->blocklist`). Needs a
 * full-access API key.
 */
class Blocklist
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /** @return array<string,mixed> `data` (the entries) and `limit` (how many it can hold). */
    public function list(): array
    {
        return $this->client->request('GET', '/v1/blocklist');
    }

    /** Block an address (a@b.com) or a whole domain (b.com). @return array<string,mixed> */
    public function create(string $pattern): array
    {
        return $this->client->request('POST', '/v1/blocklist', ['pattern' => $pattern]);
    }

    /** @return array<string,mixed> */
    public function remove(string $id): array
    {
        return $this->client->request('DELETE', '/v1/blocklist/' . rawurlencode($id));
    }
}
