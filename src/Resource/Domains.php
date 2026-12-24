<?php

declare(strict_types=1);

namespace Quolle\Resource;

use Quolle\Client;

/**
 * Sending domains (`$quolle->domains`). Needs a full-access API key.
 */
class Domains
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /** @return array<int,array<string,mixed>> Every sending domain, with verification and warm-up state. */
    public function list(): array
    {
        return $this->client->request('GET', '/v1/domains')['domains'] ?? [];
    }

    /**
     * Add a domain (e.g. "mail.example.com").
     *
     * @return array<string,mixed> `domain` and the `dnsRecords` to publish.
     */
    public function create(string $domain): array
    {
        return $this->client->request('POST', '/v1/domains', ['domain' => $domain]);
    }

    /** @return array<string,mixed> One domain. */
    public function get(string $id): array
    {
        return $this->client->request('GET', '/v1/domains/' . rawurlencode($id))['domain'] ?? [];
    }

    /**
     * The DNS records to publish. With `['check' => true]` each record also
     * carries its DNS `status` (ok, missing or wrong) and the value `found`.
     * While another account holds the domain, the answer has a `claim` note.
     *
     * @param array{check?:bool} $params
     * @return array<string,mixed>
     */
    public function records(string $id, array $params = []): array
    {
        $query = !empty($params['check']) ? ['check' => 'true'] : [];
        return $this->client->request('GET', Client::withQuery('/v1/domains/' . rawurlencode($id) . '/records', $query));
    }

    /** Check DNS again now instead of waiting for the next automatic check. @return array<string,mixed> */
    public function verify(string $id): array
    {
        return $this->client->request('POST', '/v1/domains/' . rawurlencode($id) . '/recheck');
    }

    /** Verification state of one domain, without checking DNS again. @return array<string,mixed> */
    public function status(string $id): array
    {
        return $this->client->request('GET', '/v1/domains/' . rawurlencode($id) . '/status');
    }

    /** Turn open and click tracking on or off for mail from this domain. @return array<string,mixed> */
    public function setTracking(string $id, bool $enabled): array
    {
        return $this->client->request('PATCH', '/v1/domains/' . rawurlencode($id) . '/tracking', ['enabled' => $enabled]);
    }

    /**
     * Serve tracked links from your own subdomain (e.g. links.example.com).
     * Returns the CNAME to publish; then verifyTrackingDomain().
     *
     * @return array<string,mixed>
     */
    public function setTrackingDomain(string $id, string $trackingDomain): array
    {
        $path = '/v1/domains/' . rawurlencode($id) . '/tracking-domain';
        return $this->client->request('PUT', $path, ['trackingDomain' => $trackingDomain]);
    }

    /** Check the tracking domain's DNS now. @return array<string,mixed> */
    public function verifyTrackingDomain(string $id): array
    {
        return $this->client->request('POST', '/v1/domains/' . rawurlencode($id) . '/tracking-domain/verify');
    }

    /** Go back to Quolle's own tracking domain. @return array<string,mixed> */
    public function removeTrackingDomain(string $id): array
    {
        return $this->client->request('DELETE', '/v1/domains/' . rawurlencode($id) . '/tracking-domain');
    }

    /**
     * Email the DNS records to whoever manages DNS, with an optional note.
     *
     * @param array{email:string,message?:string} $params
     * @return array<string,mixed>
     */
    public function shareRecords(string $id, array $params): array
    {
        return $this->client->request('POST', '/v1/domains/' . rawurlencode($id) . '/share-records', $params);
    }

    /** Remove a domain. Mail can no longer be sent from it. @return array<string,mixed> */
    public function remove(string $id): array
    {
        return $this->client->request('DELETE', '/v1/domains/' . rawurlencode($id));
    }
}
