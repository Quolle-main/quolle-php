<?php

declare(strict_types=1);

namespace Quolle\Resource;

use Quolle\Client;

/**
 * Contact lists (`$quolle->contacts->lists`). Needs a full-access API key.
 */
class ContactLists
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /** @return array<int,array<string,mixed>> Every list, with its `contactCount`. */
    public function list(): array
    {
        return $this->client->request('GET', '/v1/contacts/lists')['lists'] ?? [];
    }

    /** @return array<string,mixed> */
    public function create(string $name): array
    {
        return $this->client->request('POST', '/v1/contacts/lists', ['name' => $name]);
    }

    /**
     * Rename a list, or turn double opt-in on or off.
     *
     * @param array{name?:string,doubleOptIn?:bool,doubleOptInFrom?:string|null,doubleOptInRedirect?:string|null} $params
     * @return array<string,mixed>
     */
    public function update(string $id, array $params): array
    {
        return $this->client->request('PATCH', '/v1/contacts/lists/' . rawurlencode($id), $params);
    }

    /** Delete a list. Its contacts stay on the account. @return array<string,mixed> */
    public function remove(string $id): array
    {
        return $this->client->request('DELETE', '/v1/contacts/lists/' . rawurlencode($id));
    }

    /** @return array<string,mixed> The website sign-up form: `enabled`, `endpoint`, `embedHtml`, … */
    public function signupForm(string $id): array
    {
        return $this->client->request('GET', '/v1/contacts/lists/' . rawurlencode($id) . '/signup-form');
    }

    /**
     * Turn the sign-up form on or off, limit which sites may post to it, or rotate its key.
     *
     * @param array{enabled:bool,origins?:array<int,string>,redirectUrl?:string|null,rotate?:bool} $params
     * @return array<string,mixed>
     */
    public function setSignupForm(string $id, array $params): array
    {
        return $this->client->request('PUT', '/v1/contacts/lists/' . rawurlencode($id) . '/signup-form', $params);
    }
}
