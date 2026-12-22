<?php

declare(strict_types=1);

namespace Quolle\Resource;

use Quolle\Client;

/**
 * Contacts on lists (`$quolle->contacts`). Lists are `$quolle->contacts->lists`.
 * Needs a full-access API key.
 */
class Contacts
{
    private Client $client;

    /** Contact lists. */
    public ContactLists $lists;

    public function __construct(Client $client)
    {
        $this->client = $client;
        $this->lists = new ContactLists($client);
    }

    /**
     * One page of a list's contacts, newest first: `contacts` and `pagination`.
     * Default 100 a page, at most 500.
     *
     * @param array{page?:int,limit?:int} $params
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
