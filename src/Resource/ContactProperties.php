<?php

declare(strict_types=1);

namespace Quolle\Resource;

use Quolle\Client;

/**
 * Typed contact fields (`$quolle->contacts->properties`). A declared field's
 * values must match its type on writes through the contacts API.
 */
class ContactProperties
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /** @return array<int,array<string,mixed>> */
    public function list(): array
    {
        return $this->client->request('GET', '/v1/contacts/properties')['properties'] ?? [];
    }

    /**
     * Declare a field. Its key and type (string, number, boolean or date) are
     * fixed once declared.
     *
     * @param array{key:string,type:string,description?:string|null} $params
     * @return array<string,mixed>
     */
    public function create(array $params): array
    {
        return $this->client->request('POST', '/v1/contacts/properties', $params)['property'] ?? [];
    }

    /** Change a field's description (the only part that changes). @return array<string,mixed> */
    public function update(string $id, ?string $description): array
    {
        $path = '/v1/contacts/properties/' . rawurlencode($id);
        return $this->client->request('PATCH', $path, ['description' => $description])['property'] ?? [];
    }

    /** Remove a declaration. Contacts keep their values, now free-form. @return array<string,mixed> */
    public function remove(string $id): array
    {
        return $this->client->request('DELETE', '/v1/contacts/properties/' . rawurlencode($id));
    }
}
