<?php

declare(strict_types=1);

namespace Quolle\Resource;

use Quolle\Client;

/**
 * Kinds of mail (product news, offers) a contact can opt out of one at a time
 * (`$quolle->topics`). Needs a full-access API key.
 */
class Topics
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * Topics, each with how many people `optedOut`.
     *
     * @param array{includeArchived?:bool} $params
     * @return array<int,array<string,mixed>>
     */
    public function list(array $params = []): array
    {
        return $this->client->request('GET', Client::withQuery('/v1/topics', $params))['topics'] ?? [];
    }

    /**
     * @param array{name:string,position?:int} $params
     * @return array<string,mixed>
     */
    public function create(array $params): array
    {
        return $this->client->request('POST', '/v1/topics', $params);
    }

    /**
     * Rename, reorder, or archive (`archived: true`) a topic.
     *
     * @param array{name?:string,position?:int,archived?:bool} $params
     * @return array<string,mixed>
     */
    public function update(string $id, array $params): array
    {
        return $this->client->request('PATCH', '/v1/topics/' . rawurlencode($id), $params);
    }

    /** Archive a topic. Its opt-outs are kept. @return array<string,mixed> */
    public function remove(string $id): array
    {
        return $this->client->request('DELETE', '/v1/topics/' . rawurlencode($id));
    }

    /** @return array<string,mixed> Who opted out of this topic: `topic` and `optOuts`. */
    public function optOuts(string $id): array
    {
        return $this->client->request('GET', '/v1/topics/' . rawurlencode($id) . '/opt-outs');
    }
}
