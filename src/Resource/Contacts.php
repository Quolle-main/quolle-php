<?php

declare(strict_types=1);

namespace Quolle\Resource;

use Quolle\Client;

/**
 * Contacts (`$quolle->contacts`). A contact belongs to the account, once per
 * address; lists group them. Lists are `$quolle->contacts->lists`, typed fields
 * `$quolle->contacts->properties` and CSV import history `$quolle->contacts->imports`.
 * Where a method takes `$ref`, pass the contact's id or its email address.
 * Needs a full-access API key.
 */
class Contacts
{
    private Client $client;

    /** Contact lists. */
    public ContactLists $lists;

    /** Typed contact fields. */
    public ContactProperties $properties;

    /** CSV import history. */
    public ContactImports $imports;

    public function __construct(Client $client)
    {
        $this->client = $client;
        $this->lists = new ContactLists($client);
        $this->properties = new ContactProperties($client);
        $this->imports = new ContactImports($client);
    }

    /**
     * Every contact in the account: `contacts` and `has_more`, newest first (100
     * by default, up to 500). `email` matches part of an address.
     *
     * @param array{email?:string,listId?:string,unsubscribed?:bool,limit?:int,after?:string,before?:string} $params
     * @return array<string,mixed>
     */
    public function listAll(array $params = []): array
    {
        return $this->client->request('GET', Client::withQuery('/v1/contacts', $params));
    }

    /** One contact by id or address, with its `lists` and `optedOutOfTopics`. @return array<string,mixed> */
    public function retrieve(string $ref): array
    {
        return $this->client->request('GET', '/v1/contacts/' . rawurlencode($ref))['contact'] ?? [];
    }

    /**
     * Create a contact on no list, or on several (`listIds`, up to 20).
     *
     * @param array{email:string,firstName?:string,lastName?:string,phone?:string,metadata?:array<string,mixed>,listIds?:array<int,string>} $params
     * @return array<string,mixed>
     */
    public function add(array $params): array
    {
        return $this->client->request('POST', '/v1/contacts', $params);
    }

    /**
     * Change a contact. `metadata` is merged (null removes a key); `unsubscribed`
     * can only be set to true.
     *
     * @param array<string,mixed> $params
     * @return array<string,mixed>
     */
    public function update(string $ref, array $params): array
    {
        return $this->client->request('PATCH', '/v1/contacts/' . rawurlencode($ref), $params)['contact'] ?? [];
    }

    /** Delete a contact from the account (off every list). Its suppression record stays. @return array<string,mixed> */
    public function delete(string $ref): array
    {
        return $this->client->request('DELETE', '/v1/contacts/' . rawurlencode($ref));
    }

    /** Put a contact on a list: `contactId`, `listId`, `added`. @return array<string,mixed> */
    public function addToList(string $ref, string $listId): array
    {
        return $this->client->request('POST', '/v1/contacts/' . rawurlencode($ref) . '/lists/' . rawurlencode($listId));
    }

    /** Take a contact off a list. It stays in the account. @return array<string,mixed> */
    public function removeFromList(string $ref, string $listId): array
    {
        return $this->client->request('DELETE', '/v1/contacts/' . rawurlencode($ref) . '/lists/' . rawurlencode($listId));
    }

    /** @return array<int,array<string,mixed>> The saved segments the contact matches now. */
    public function segments(string $ref): array
    {
        return $this->client->request('GET', '/v1/contacts/' . rawurlencode($ref) . '/segments')['segments'] ?? [];
    }

    /**
     * One page of a list's contacts, newest first: `contacts` and `pagination`
     * (or `has_more` when paging with `after`/`before`). Default 100 a page,
     * at most 500.
     *
     * @param array{page?:int,limit?:int,after?:string,before?:string} $params
     * @return array<string,mixed>
     */
    public function list(string $listId, array $params = []): array
    {
        return $this->client->request('GET', Client::withQuery('/v1/contacts/' . rawurlencode($listId), $params));
    }

    /**
     * Add a contact to a list. `metadata` holds custom fields, usable in
     * segments and merge tags.
     *
     * Returns the contact when the call added it (new, or an existing contact
     * joining this list). An address already on this list is left as it is
     * and comes back as `['duplicate' => true, 'contact' => [...]]`. A likely
     * mistyped address (gamil.com) is still added, with a `warning` array:
     * `code`, `message`, `suggestion`, `confidence`.
     *
     * @param array{email:string,firstName?:string,lastName?:string,metadata?:array<string,mixed>} $params
     * @return array<string,mixed>
     */
    public function create(string $listId, array $params): array
    {
        return $this->client->request('POST', '/v1/contacts/' . rawurlencode($listId), $params);
    }

    /** Remove a contact from a list. @return array<string,mixed> */
    public function remove(string $listId, string $contactId): array
    {
        return $this->client->request('DELETE', '/v1/contacts/' . rawurlencode($listId) . '/' . rawurlencode($contactId));
    }

    /** Send a pending contact's double opt-in confirmation again. @return array<string,mixed> */
    public function resendConfirmation(string $listId, string $contactId): array
    {
        $path = '/v1/contacts/' . rawurlencode($listId) . '/' . rawurlencode($contactId) . '/resend-confirmation';
        return $this->client->request('POST', $path);
    }

    /**
     * Import a CSV (with an `email` column) into a list.
     *
     * Give the CSV as `file` (a path) or `csv` (its contents). `consent` says
     * how these people agreed to hear from you, and is required: bought,
     * rented or scraped lists can't be imported. Known misspelled domains
     * (gamil.com) are skipped unless `typos` is `fix` or `keep`. Extra columns
     * become custom fields.
     *
     * ```php
     * $quolle->contacts->import($listId, ['file' => 'customers.csv', 'consent' => 'customers']);
     * ```
     *
     * @param array{file?:string,csv?:string,consent:string,typos?:string,filename?:string} $params
     * @return array<string,mixed>
     */
    public function import(string $listId, array $params): array
    {
        if (isset($params['file'])) {
            $content = @file_get_contents($params['file']);
            if ($content === false) {
                throw new \InvalidArgumentException("Could not read {$params['file']}");
            }
            $filename = $params['filename'] ?? basename($params['file']);
        } elseif (isset($params['csv'])) {
            $content = $params['csv'];
            $filename = $params['filename'] ?? 'contacts.csv';
        } else {
            throw new \InvalidArgumentException('Pass the CSV as `file` (a path) or `csv` (its contents).');
        }
        if (!isset($params['consent'])) {
            throw new \InvalidArgumentException(
                '`consent` is required: signup_form, customers, event or other_opt_in.'
            );
        }
        $form = [
            'file' => ['content' => $content, 'filename' => $filename, 'type' => 'text/csv'],
            'consent' => $params['consent'],
            'typos' => $params['typos'] ?? null,
        ];
        return $this->client->call('POST', '/v1/contacts/' . rawurlencode($listId) . '/import', ['form' => $form]);
    }
}
