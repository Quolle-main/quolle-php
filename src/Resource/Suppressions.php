<?php

declare(strict_types=1);

namespace Quolle\Resource;

use Quolle\Client;

/**
 * Addresses Quolle won't mail (`$quolle->suppressions`). Needs a full-access API key.
 */
class Suppressions
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * One page: `data`, `total` and `nextCursor` (pass it as `cursor` for the
     * next). Default 50 a page, at most 100. `since` is ISO 8601.
     *
     * @param array{email?:string,reason?:string,since?:string,cursor?:string,limit?:int} $params
     * @return array<string,mixed>
     */
    public function list(array $params = []): array
    {
        return $this->client->request('GET', Client::withQuery('/v1/suppressions', $params));
    }

    /** Stop mailing an address. @return array<string,mixed> */
    public function create(string $email): array
    {
        return $this->client->request('POST', '/v1/suppressions', ['email' => $email]);
    }

    /**
     * Mail an address again. Refused for complaints and unsubscribes (only the
     * recipient can undo those) and limited for bounces.
     *
     * @return array<string,mixed>
     */
    public function remove(string $email): array
    {
        return $this->client->request('DELETE', '/v1/suppressions/' . rawurlencode($email));
    }
}
