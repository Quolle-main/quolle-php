# Quolle PHP SDK

Official PHP client for the [Quolle](https://quolle.com) email API.

## Install

```bash
composer require quolle/quolle-php
```

Requires PHP 8.1+ with the `curl` and `json` extensions.

## Quick start

```php
require 'vendor/autoload.php';

$quolle = new \Quolle\Client('qle_...'); // or set QUOLLE_API_KEY

$result = $quolle->emails->send([
    'from'    => 'hello@mail.yourdomain.com',
    'to'      => 'customer@example.com',
    'subject' => 'Welcome!',
    'html'    => '<h1>Thanks for signing up</h1>',
]);

echo "Queued: " . $result['id'];
```

## Sending

### Multiple recipients

```php
$quolle->emails->send([
    'from'    => 'hello@mail.yourdomain.com',
    'to'      => ['a@example.com', 'b@example.com'],
    'subject' => 'Announcement',
    'html'    => '<p>Hello everyone</p>',
]);
```

### Copies, reply-to and headers

```php
$quolle->emails->send([
    'from'    => 'hello@mail.yourdomain.com',
    'to'      => 'ada@example.com',
    'cc'      => 'accounts@example.com',                // to + cc + bcc: at most 50 addresses
    'bcc'     => ['audit@yourdomain.com'],
    'replyTo' => ['support@yourdomain.com', 'ada.manager@yourdomain.com'],  // up to 10
    'headers' => ['X-Entity-Ref-ID' => 'order-1042'],   // up to 12 of your own headers
    'topicId' => 'topic_product_news',                  // skipped if the contact opted out of it
    'subject' => 'Your order',
    'html'    => '<p>…</p>',
]);
```

`cc` and `bcc` aren't accepted by `sendBatch`.

### Templates

```php
$quolle->emails->send([
    'from'      => 'hello@mail.yourdomain.com',
    'to'        => 'customer@example.com',
    'template'  => 'welcome-email',
    'variables' => ['firstName' => 'Amaka', 'planName' => 'Starter'],
]);
```

### Scheduled send

```php
$quolle->emails->send([
    'from'        => 'hello@mail.yourdomain.com',
    'to'          => 'customer@example.com',
    'subject'     => 'Your weekly digest',
    'html'        => '<p>Here is what happened this week.</p>',
    'scheduledAt' => '2026-12-25T09:00:00.000Z',
]);
```

### Idempotency

```php
$quolle->emails->send([
    'from'    => 'billing@mail.yourdomain.com',
    'to'      => 'customer@example.com',
    'subject' => 'Invoice #1234',
    'html'    => '<p>Your invoice is attached.</p>',
], 'order_invoice_12345');
```

### Batch

Up to 100 emails in one all-or-nothing request:

```php
$result = $quolle->emails->sendBatch([
    ['from' => 'hello@mail.yourdomain.com', 'to' => 'a@example.com',
     'subject' => 'Hi Alice', 'html' => '<p>Hi Alice</p>'],
    ['from' => 'hello@mail.yourdomain.com', 'to' => 'b@example.com',
     'subject' => 'Hi Bob', 'html' => '<p>Hi Bob</p>'],
]);

echo "Queued {$result['queued']}";
```

### Attachments

Add an `attachments` array — each with `filename`, base64 `content`, and an optional
`contentType`. Up to 20 files, 10 MB total.

```php
$quolle->emails->send([
    'from'    => 'billing@mail.yourdomain.com',
    'to'      => 'customer@example.com',
    'subject' => 'Your invoice',
    'html'    => '<p>Invoice attached.</p>',
    'attachments' => [
        [
            'filename'    => 'invoice.pdf',
            'content'     => base64_encode(file_get_contents('invoice.pdf')),
            'contentType' => 'application/pdf',
        ],
    ],
]);
```

## Retrieve & cancel

```php
$email = $quolle->emails->get('a1b2c3d4-...');
echo $email['status']; // queued | sending | sent | delivered | bounced | failed

$quolle->emails->cancel('a1b2c3d4-...'); // only while status == "scheduled"
$quolle->emails->reschedule('a1b2c3d4-...', '2027-01-05T09:00:00Z'); // move it instead

$files = $quolle->emails->attachments('a1b2c3d4-...');                  // names, types and sizes it carried
$link = $quolle->emails->share('a1b2c3d4-...', ['expiresInHours' => 24]); // $link['url']: a view-only page
```

## Error handling

```php
use Quolle\QuolleException;

try {
    $quolle->emails->send([
        'from' => 'hello@mail.yourdomain.com', 'to' => 'customer@example.com',
        'subject' => 'Welcome!', 'html' => '<h1>Welcome</h1>',
    ]);
} catch (QuolleException $e) {
    echo $e->statusCode;      // e.g. 402
    echo $e->errorCode;       // e.g. "monthly_quota_exceeded" — branch on this
    echo $e->getMessage();    // e.g. "Monthly limit reached"
    print_r($e->data);        // extra fields, e.g. ['limit' => 3000]
}
```

## Testing your integration

Send to a reserved test address to simulate any outcome without touching your
sending reputation: `delivered@test.quolle.com`, `bounced@test.quolle.com`,
`complained@test.quolle.com`, `suppressed@test.quolle.com`.

## Verifying webhooks

Confirm an incoming webhook really came from Quolle. Pass the **raw** request body, the `Quolle-Signature` header, and your signing secret (`whsec_…`):

```php
use Quolle\QuolleException;

$rawBody = file_get_contents('php://input');
try {
    $event = $quolle->webhooks->verify(
        $rawBody,
        $_SERVER['HTTP_QUOLLE_SIGNATURE'],
        'whsec_your_signing_secret'
    );
    // $event['event'] === 'email.delivered'
} catch (QuolleException $e) {
    http_response_code(400);
}
```

HMAC-SHA256 with a 5-minute timestamp window (replay protection).

## Domains, API keys and webhooks

These need a **full-access** API key. A sending-only key gets `403` with code `restricted_api_key`, so a key you ship in an app can't create keys or change your domains.

```php
// Domains
$created = $quolle->domains->create('mail.example.com');  // $created['dnsRecords'] to publish
$quolle->domains->verify($created['domain']['id']);       // check DNS now
foreach ($quolle->domains->list() as $d) {
    echo $d['domain'], ' ', $d['status'], PHP_EOL;
}
$quolle->domains->records($created['domain']['id'], ['check' => true]); // each record's DNS status, and what was found

// API keys
$new = $quolle->apiKeys->create(['name' => 'web app', 'scope' => 'sending', 'domains' => ['mail.example.com']]);
echo $new['key'];                                           // shown once
$quolle->apiKeys->rename($new['id'], 'web app (old)');
$quolle->apiKeys->remove($new['id']);

// Every request made with your keys in the last 30 days
$page = $quolle->requestLogs->list(['status' => '4xx', 'limit' => 50]);     // $page['data'], $page['has_more']
$older = $quolle->requestLogs->list(['after' => end($page['data'])['id']]);

// Webhook endpoints
$hook = $quolle->webhooks->create('https://example.com/hooks/quolle', ['email.delivered', 'email.bounced']);
// $hook['secret'] (whsec_…) is shown once; store it for $quolle->webhooks->verify(...)
$quolle->webhooks->test($hook['id']);
foreach ($quolle->webhooks->deliveries($hook['id'], ['status' => 'failed']) as $d) {
    $quolle->webhooks->redeliver($hook['id'], $d['id']);
}
$newSecret = $quolle->webhooks->rotateSecret($hook['id'])['secret'];

// Tracking
$quolle->domains->setTracking($created['domain']['id'], true);
$quolle->domains->setTrackingDomain($created['domain']['id'], 'links.example.com');  // then verifyTrackingDomain()
```

## Contacts and lists

Everything from here on also needs a full-access key. As with sending, parameters are arrays with the API's own field names.

```php
$list = $quolle->contacts->lists->create('Newsletter');
$quolle->contacts->lists->update($list['id'], ['doubleOptIn' => true, 'doubleOptInFrom' => 'Acme <hello@mail.example.com>']);

$quolle->contacts->create($list['id'], ['email' => 'ada@example.com', 'firstName' => 'Ada', 'metadata' => ['plan' => 'pro']]);
$page = $quolle->contacts->list($list['id'], ['page' => 1, 'limit' => 100]);   // $page['contacts'], $page['pagination']

// Import a CSV. `consent` says how these people agreed to hear from you, and is
// required: bought, rented or scraped lists can't be imported. Extra columns
// become custom fields.
$result = $quolle->contacts->import($list['id'], [
    'file'    => 'customers.csv',   // or 'csv' => $contents
    'consent' => 'customers',       // signup_form | customers | event | other_opt_in
    'typos'   => 'fix',             // gamil.com -> gmail.com (default: skip them)
]);
echo $result['message'];

// A sign-up form for your website
$form = $quolle->contacts->lists->setSignupForm($list['id'], ['enabled' => true, 'origins' => ['https://example.com']]);
echo $form['embedHtml'];
```

A contact belongs to your account, once per address; lists group them. Methods that take a contact accept its id or its email address:

```php
$quolle->contacts->add(['email' => 'grace@example.com', 'listIds' => [$list['id']]]);  // or on no list at all
$page = $quolle->contacts->listAll(['email' => 'example.com', 'limit' => 100]);     // then 'after' => <last id>
$grace = $quolle->contacts->retrieve('grace@example.com');                          // with its lists and topic opt-outs
$quolle->contacts->update($grace['id'], ['metadata' => ['plan' => 'pro', 'trial' => null]]); // merged; null removes a key
$quolle->contacts->addToList($grace['id'], $otherList['id']);
$quolle->contacts->removeFromList($grace['id'], $list['id']);
$quolle->contacts->segments($grace['id']);                                          // segments it matches now
$quolle->contacts->delete($grace['id']);                                            // off every list

// Typed fields: a declared field's values must match its type
$quolle->contacts->properties->create(['key' => 'renewsOn', 'type' => 'date', 'description' => 'Next renewal']);
// Each CSV import and what came of it
$imports = $quolle->contacts->imports->list()['imports'];
```

Segments, topics, suppressions and the blocklist work the same way:

```php
$pro = $quolle->segments->create('Pro', [/* see $quolle->segments->fields() */]);
$quolle->segments->preview($pro['rule']);               // ['total' => …, 'sample' => […]]

$quolle->topics->create(['name' => 'Product news']);    // kinds of mail a contact can opt out of
$quolle->suppressions->create('bounced@example.com');
$quolle->suppressions->createMany(['a@example.com', 'b@example.com']);  // up to 100
$result = $quolle->suppressions->removeMany(['a@example.com']);        // $result['failed'] says why
$quolle->blocklist->create('competitor.example');       // an address or a whole domain
```

## Campaigns

Marketing campaigns to a list (the API's `/v1/broadcasts`). They need a marketing plan and an approved account. Unsubscribed, bounced and complained addresses, and topic opt-outs, are left out automatically.

```php
$draft = ['listId' => $list['id'], 'from' => 'Acme <news@mail.example.com>', 'subject' => 'Hi {{firstName}}', 'html' => '<p>…</p>'];

$check = $quolle->campaigns->preflight($draft);                      // $check['ok'], $check['issues']
$reach = $quolle->campaigns->preview(['listId' => $list['id'], 'segmentId' => $pro['id']]);
$quolle->campaigns->test($draft + ['to' => 'me@example.com']);

$sent = $quolle->campaigns->create(
    $draft + ['segmentId' => $pro['id'], 'scheduledAt' => '2027-01-05T09:00:00Z'],
    ['idempotency_key' => 'jan-newsletter']                          // a retry can't send it twice
);

$campaign = $quolle->campaigns->get($sent['id']);                    // stats, dispatch, recipients
$csv = $quolle->campaigns->exportRecipients($sent['id'], ['filter' => 'not_opened']);
$links = $quolle->campaigns->links($sent['id'])['links'];             // what people clicked
file_put_contents('report.pdf', $quolle->campaigns->report($sent['id']));   // or ['format' => 'xlsx']
$quolle->campaigns->cancel($sent['id']);
```

### Drafts

Save a campaign and send it later. Every field is optional until you send:

```php
$d = $quolle->campaigns->createDraft(['name' => 'February promo', 'listId' => $list['id']]);
$quolle->campaigns->updateDraft($d['id'], ['subject' => 'February offers', 'html' => '<p>…</p>', 'from' => 'Acme <news@mail.example.com>']);
$quolle->campaigns->get($d['id'])['draft'];                        // the saved content
$quolle->campaigns->sendDraft($d['id'], [], ['idempotency_key' => 'send-' . $d['id']]);  // or ['scheduledAt' => …]
$copy = $quolle->campaigns->duplicate($sent['id']);               // any campaign, as a new draft
$quolle->campaigns->deleteDraft($copy['id']);
```

A draft that's missing something gets a `400` from `sendDraft`, naming the fields, and stays a draft. `campaigns->list()` takes `limit`, `after` and `before`; `listPage()` also returns `has_more`.

Start from a saved template: `$t = $quolle->campaigns->fromTemplate($templateId)` gives its subject and HTML (layout included), and `unknownFields` lists merge tags no contact has. Pass `'templateId' => $t['templateId']` to `create()` to record where it came from.

### Held campaigns

A campaign stopped part-way through is **held**: the people it hasn't reached yet wait, and `$campaign['hold']` says why. If `$campaign['hold']['resumable']` is true, your account stopped it (an unpaid or lapsed marketing plan, a plan limit, a sending domain that stopped verifying); deal with that, then:

```php
$quolle->campaigns->resume($campaignId);   // re-checks the plan, limits and domain, then sends the rest
```

If a reason still stands, `resume()` throws a `QuolleException` whose `$errorCode` says which (e.g. `subscription_past_due`). A campaign Quolle held (spam complaints, bounces, a failed test batch) has `resumable` false: contact support, or `cancel()` it to skip the rest.

## Offers and purchases

Give every person in a campaign their own coupon code, tell Quolle about your orders, and each campaign's report shows what it earned.

```php
// Quolle makes a unique code per recipient: XMAS-7KQ2MP4D
$offer = $quolle->offers->create([
    'name' => 'Christmas gift',
    'description' => '15% off your next order',
    'kind' => 'generated',
    'prefix' => 'XMAS',
    'expiresAt' => '2026-12-31T23:59:59+01:00',
])['offer'];

// Or hand out your own codes, one per recipient
$own = $quolle->offers->create(['name' => 'Free delivery', 'kind' => 'uploaded', 'codes' => ['SHIP-001', 'SHIP-002']])['offer'];
$quolle->offers->uploadCodes($own['id'], $moreCodes);

// Each recipient's email shows their code where you put {{offerCode}}
$quolle->campaigns->create([
    'listId' => $listId, 'from' => 'news@acme.com', 'subject' => 'A gift for you',
    'html' => '<p>Your code: {{offerCode}}</p>', 'offerId' => $offer['id'],
]);

// At checkout
$check = $quolle->offers->checkCode('XMAS-7KQ2MP4D');   // valid, reason, email, campaignId, ...
if ($check['valid']) {
    $quolle->offers->redeemCode($check['code'], ['orderId' => '1001']);
}

// Report each paid order. Safe to retry: the same orderId is recorded once.
$r = $quolle->purchases->report([
    'orderId' => '1001', 'email' => 'ada@example.com', 'amount' => 15000, 'currency' => 'NGN', 'code' => 'XMAS-7KQ2MP4D',
]);
echo $r['purchase']['campaignId'], ' ', $r['purchase']['attributedBy'];

print_r($quolle->campaigns->get($campaignId)['revenue']);   // purchases, buyers, revenue per currency, conversionRate
$quolle->purchases->list(['campaignId' => $campaignId]);
$quolle->purchases->refund('1001');   // comes off revenue
```

A purchase counts for the campaign whose coupon code was used, otherwise for the last campaign the buyer clicked in the 7 days before buying.

## Automations

```php
$sender = 'Acme <hello@mail.example.com>';
$welcome = $quolle->automations->create([
    'name' => 'Welcome series',
    'steps' => [
        ['key' => 'start', 'type' => 'trigger', 'config' => ['on' => 'list', 'listId' => $list['id']]],  // or on: event / date
        ['key' => 'hello', 'type' => 'send_email', 'config' => ['template' => 'welcome', 'from' => $sender]],
        ['key' => 'wait', 'type' => 'delay', 'config' => ['duration' => '2d']],
        ['key' => 'tips', 'type' => 'send_email', 'config' => ['template' => 'getting-started', 'from' => $sender]],
    ],
    'connections' => [
        ['from' => 'start', 'to' => 'hello'],
        ['from' => 'hello', 'to' => 'wait'],
        ['from' => 'wait', 'to' => 'tips'],
    ],
]);
$quolle->automations->test($welcome['id'], ['email' => 'me@example.com', 'sendToMe' => true]);
$quolle->automations->enable($welcome['id']);

$running = $quolle->automations->runs($welcome['id'], ['status' => 'running']);
$quolle->automations->disable($welcome['id']);   // runs in progress finish
```

Step types: `trigger`, `delay`, `send_email`, `condition`, `wait_for_event`, `contact_update`, `contact_delete`, `add_to_topic`, `add_to_list` and `webhook`. For the more involved ones (conditions, webhooks), build the automation in the dashboard and `get()` it to see the config it uses.

## Templates

```php
$quolle->templates->create([
    'slug'    => 'welcome',
    'name'    => 'Welcome',
    'subject' => 'Welcome, {{name}}',
    'body'    => '<p>Hi {{name}}, thanks for joining.</p>',   // Handlebars, checked when saved
]);
$quolle->emails->send(['from' => 'Acme <hello@mail.example.com>', 'to' => 'ada@example.com', 'template' => 'welcome', 'variables' => ['name' => 'Ada']]);

$templates = array_values(array_filter($quolle->templates->list(), fn ($t) => $t['slug'] === 'welcome'));
$quolle->templates->update($templates[0]['id'], ['subject' => 'Welcome aboard, {{name}}']);
$history = $quolle->templates->versions($templates[0]['id']);

$copy = $quolle->templates->duplicate($templates[0]['id']);   // a draft copy, "welcome-copy"
$quolle->templates->update($copy['id'], ['body' => '<p>…</p>']);
$quolle->templates->publish($copy['id']);                     // drafts can't be sent until published
```

## Anything else

`$quolle->call($method, $path, $options)` reaches any API route with the same authentication, retries and errors:

```php
$usage = $quolle->call('GET', '/v1/usage');
```

## Automatic retries

Transient failures — HTTP 429 (rate limit) and 5xx, plus network errors — are retried automatically with exponential backoff, honoring the `Retry-After` header. To avoid double-sending, a POST is only retried on a 5xx/network error when you pass an idempotency key; a 429 is always safe to retry (the request was never processed). Quota limits are the exception: `daily_quota_exceeded` and `warmup_limit_exceeded` (and any `Retry-After` over 60 seconds) are thrown immediately, because they reset at a fixed time, not in seconds; check `$e->errorCode` and queue the send for later. Tune with `max_retries` in the options array (default 3).

## License

MIT
# quolle-php
