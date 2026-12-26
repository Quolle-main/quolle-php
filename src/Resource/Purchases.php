<?php

declare(strict_types=1);

namespace Quolle\Resource;

use Quolle\Client;

/**
 * Tell Quolle about orders (`$quolle->purchases`). Each is credited to the
 * campaign whose coupon code was used, else the last campaign the buyer clicked
 * in the 7 days before buying.
 */
class Purchases
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * Report a paid order: `['purchase' => ..., 'duplicate' => bool]`.
     *
     * `amount` is in major units (15000.5 is ₦15,000.50); `currency` defaults to
     * NGN. Give the buyer's `email` or a `contactId`. `code` is the coupon code
     * used, if any. Safe to retry: the same `orderId` is recorded once, and a
     * repeat answers `duplicate: true`.
     *
     * @param array{orderId:string,amount:int|float|string,email?:string,contactId?:string,currency?:string,code?:string,occurredAt?:string,metadata?:array<string,mixed>} $params
     * @return array<string,mixed>
     */
    public function report(array $params): array
    {
        return $this->client->request('POST', '/v1/purchases', $params);
    }

    /**
     * Newest first: `['data' => [...], 'has_more' => bool]`.
     *
     * @param array{campaignId?:string,email?:string,limit?:int,after?:string,before?:string} $params
     * @return array{data:array<int,array<string,mixed>>,has_more:bool}
     */
    public function list(array $params = []): array
    {
        $r = $this->client->request('GET', Client::withQuery('/v1/purchases', $params));
        return ['data' => $r['data'] ?? [], 'has_more' => (bool) ($r['has_more'] ?? false)];
    }

    /** One purchase, by your order id. @return array<string,mixed> */
    public function get(string $orderId): array
    {
        return $this->client->request('GET', '/v1/purchases/' . rawurlencode($orderId))['purchase'] ?? [];
    }

    /** It stops counting toward revenue and the buyer's purchase count. @return array<string,mixed> */
    public function refund(string $orderId): array
    {
        return $this->client->request('POST', '/v1/purchases/' . rawurlencode($orderId) . '/refund')['purchase'] ?? [];
    }
}
