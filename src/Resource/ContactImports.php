<?php

declare(strict_types=1);

namespace Quolle\Resource;

use Quolle\Client;

/** Each CSV import and what came of it (`$quolle->contacts->imports`). */
class ContactImports
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * `imports` and `has_more`, newest first (50 by default, up to 100).
     *
     * @param array{limit?:int,after?:string,before?:string} $params
     * @return array<string,mixed>
     */
    public function list(array $params = []): array
    {
        return $this->client->request('GET', Client::withQuery('/v1/contacts/imports', $params));
    }

    /** One import, with its full `summary`. @return array<string,mixed> */
    public function get(string $id): array
    {
        return $this->client->request('GET', '/v1/contacts/imports/' . rawurlencode($id))['import'] ?? [];
    }
}
