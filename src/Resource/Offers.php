<?php

declare(strict_types=1);

namespace Quolle\Resource;

use Quolle\Client;

/**
 * Coupon offers (`$quolle->offers`). Attach one to a campaign with `offerId`
 * and each recipient gets their own code, shown where the message has
 * `{{offerCode}}`.
 */
class Offers
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * Offers, each with `codes`: how many are given, used and left.
     *
     * @param array{includeArchived?:bool} $params
     * @return array<int,array<string,mixed>>
     */
    public function list(array $params = []): array
    {
        return $this->client->request('GET', Client::withQuery('/v1/offers', $params))['data'] ?? [];
    }

    /**
     * Create an offer: `['offer' => ..., 'upload' => ...]`. `kind` "generated"
     * makes a unique code per recipient (`prefix` "XMAS" gives XMAS-7KQ2MP4D);
     * "uploaded" hands out your own `codes`, one per recipient (up to 10,000
     * here; more with uploadCodes()).
     *
     * @param array{name:string,kind:string,description?:string|null,prefix?:string|null,expiresAt?:string|null,codes?:array<int,string>} $params
     * @return array<string,mixed>
     */
    public function create(array $params): array
    {
        return $this->client->request('POST', '/v1/offers', $params);
    }

    /** @return array<string,mixed> */
    public function get(string $id): array
    {
        return $this->client->request('GET', '/v1/offers/' . rawurlencode($id))['offer'] ?? [];
    }

    /**
     * Rename, change expiry, or withdraw (`archived: true`). Null clears the
     * description or expiry.
     *
     * @param array{name?:string,description?:string|null,expiresAt?:string|null,archived?:bool} $params
     * @return array<string,mixed>
     */
    public function update(string $id, array $params): array
    {
        return $this->client->request('PATCH', '/v1/offers/' . rawurlencode($id), $params)['offer'] ?? [];
    }

    /**
     * Add your own codes to an uploaded offer, up to 10,000 at a time:
     * `['upload' => ['added', 'duplicates', 'invalid'], 'offer' => ...]`.
     *
     * @param array<int,string> $codes
     * @return array<string,mixed>
     */
    public function uploadCodes(string $id, array $codes): array
    {
        return $this->client->request('POST', '/v1/offers/' . rawurlencode($id) . '/codes', ['codes' => $codes]);
    }

    /**
     * An offer's codes: `['data' => [...], 'has_more' => bool]`.
     *
     * @param array{status?:string,limit?:int,after?:string,before?:string} $params
     * @return array{data:array<int,array<string,mixed>>,has_more:bool}
     */
    public function listCodes(string $id, array $params = []): array
    {
        $r = $this->client->request('GET', Client::withQuery('/v1/offers/' . rawurlencode($id) . '/codes', $params));
        return ['data' => $r['data'] ?? [], 'has_more' => (bool) ($r['has_more'] ?? false)];
    }

    /**
     * For a checkout: `valid`, and if not, `reason` ("redeemed", "expired",
     * "archived"), plus who it was given to and in which campaign.
     *
     * @return array<string,mixed>
     */
    public function checkCode(string $code): array
    {
        return $this->client->request('GET', '/v1/offers/codes/' . rawurlencode(trim($code)))['code'] ?? [];
    }

    /**
     * Spend a code. Throws a QuolleException with status 409 when already used,
     * 422 when expired or withdrawn.
     *
     * @param array{orderId?:string} $params
     * @return array<string,mixed>
     */
    public function redeemCode(string $code, array $params = []): array
    {
        $path = '/v1/offers/codes/' . rawurlencode(trim($code)) . '/redeem';
        return $this->client->request('POST', $path, $params)['code'] ?? [];
    }
}
