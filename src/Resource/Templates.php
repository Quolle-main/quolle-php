<?php

declare(strict_types=1);

namespace Quolle\Resource;

use Quolle\Client;

/**
 * Email templates (`$quolle->templates`). Send with one by passing its slug:
 * `$quolle->emails->send(['template' => 'welcome', 'variables' => [...], ...])`.
 * Needs a full-access API key.
 */
class Templates
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /** @return array<int,array<string,mixed>> Every template, without the bodies (use get() for those). */
    public function list(): array
    {
        return $this->client->request('GET', '/v1/templates')['templates'] ?? [];
    }

    /**
     * Create a template. `body` is Handlebars, checked when saved so a broken
     * one can't reach a send.
     *
     * @param array{slug:string,name:string,subject:string,body:string,textBody?:string,layout?:string,draft?:bool} $params
     * @return array<string,mixed>
     */
    public function create(array $params): array
    {
        return $this->client->request('POST', '/v1/templates', $params)['template'] ?? [];
    }

    /** @return array<string,mixed> */
    public function get(string $id): array
    {
        return $this->client->request('GET', '/v1/templates/' . rawurlencode($id))['template'] ?? [];
    }

    /**
     * Change a template; each save keeps the previous version. `textBody: null`
     * removes the plain-text version and `layout: null` detaches the layout.
     *
     * @param array<string,mixed> $params
     * @return array<string,mixed>
     */
    public function update(string $id, array $params): array
    {
        return $this->client->request('PUT', '/v1/templates/' . rawurlencode($id), $params)['template'] ?? [];
    }

    /** @return array<string,mixed> */
    public function remove(string $id): array
    {
        return $this->client->request('DELETE', '/v1/templates/' . rawurlencode($id));
    }

    /** Publish a draft so it can be sent. Changes nothing else and writes no version. @return array<string,mixed> */
    public function publish(string $id): array
    {
        return $this->client->request('POST', '/v1/templates/' . rawurlencode($id) . '/publish')['template'] ?? [];
    }

    /**
     * Copy a template as a draft with its own history. `slug` defaults to the
     * original's plus `-copy`, `name` to the original's plus "(copy)".
     *
     * @param array{slug?:string,name?:string} $params
     * @return array<string,mixed>
     */
    public function duplicate(string $id, array $params = []): array
    {
        return $this->client->request('POST', '/v1/templates/' . rawurlencode($id) . '/duplicate', $params)['template'] ?? [];
    }

    /** @return array<int,array<string,mixed>> Version history, newest first. */
    public function versions(string $id): array
    {
        return $this->client->request('GET', '/v1/templates/' . rawurlencode($id) . '/versions')['versions'] ?? [];
    }

    /** @return array<string,mixed> One past version, with its body. */
    public function version(string $id, string $versionId): array
    {
        $path = '/v1/templates/' . rawurlencode($id) . '/versions/' . rawurlencode($versionId);
        return $this->client->request('GET', $path)['version'] ?? [];
    }

    /**
     * How mail sent with this template performed, between `from` and `to` (ISO 8601).
     *
     * @param array{from?:string,to?:string} $params
     * @return array<string,mixed>
     */
    public function stats(string $id, array $params = []): array
    {
        return $this->client->request('GET', Client::withQuery('/v1/templates/' . rawurlencode($id) . '/stats', $params));
    }

    /**
     * The same figures over time.
     *
     * @param array{from?:string,to?:string} $params
     * @return array<string,mixed>
     */
    public function timeseries(string $id, array $params = []): array
    {
        return $this->client->request('GET', Client::withQuery('/v1/templates/' . rawurlencode($id) . '/stats/timeseries', $params));
    }
}
