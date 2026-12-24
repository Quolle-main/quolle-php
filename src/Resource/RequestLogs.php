<?php

declare(strict_types=1);

namespace Quolle\Resource;

use Quolle\Client;

/**
 * Every request made with your API keys in the last 30 days
 * (`$quolle->requestLogs`): status, timing, and for an error the code and
 * message returned. Bodies aren't recorded. Needs a full-access API key.
 */
class RequestLogs
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * `data` and `has_more`, newest first (50 by default, up to 100). `status` is
     * an exact code (422) or a class ("4xx").
     *
     * @param array{status?:int|string,method?:string,apiKeyId?:string,limit?:int,after?:string,before?:string} $params
     * @return array<string,mixed>
     */
    public function list(array $params = []): array
    {
        return $this->client->request('GET', Client::withQuery('/v1/request-logs', $params));
    }

    /** @return array<string,mixed> */
    public function get(string $id): array
    {
        return $this->client->request('GET', '/v1/request-logs/' . rawurlencode($id))['log'] ?? [];
    }
}
