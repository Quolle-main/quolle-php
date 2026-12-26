<?php

declare(strict_types=1);

namespace Quolle\Tests;

use PHPUnit\Framework\TestCase;
use Quolle\Client;
use Quolle\QuolleException;

/** Records every JSON request; returns one canned body for all of them. */
class Recorder extends Client
{
    /** @var array<int,array{line:string,body:array<string,mixed>|null,headers:array<string,string>}> */
    public array $calls = [];

    public function __construct()
    {
        parent::__construct('qle_test');
    }

    public function request(string $method, string $path, ?array $body = null, array $headers = []): array
    {
        $this->calls[] = ['line' => "$method $path", 'body' => $body, 'headers' => $headers];
        return [
            'lists' => [['id' => 'l1', 'contactCount' => 3]], 'segments' => [], 'topics' => [],
            'broadcasts' => [['id' => 'b1']], 'runs' => [['id' => 'run1']], 'templates' => [],
            'template' => ['id' => 'tp1', 'slug' => 'welcome'], 'versions' => [['id' => 'v1']],
            'version' => ['id' => 'v1', 'body' => '<p/>'],
            'data' => [['id' => 'x1']], 'has_more' => true, 'purchase' => ['orderId' => '1001'], 'duplicate' => false,
            'offer' => ['id' => 'of_1'], 'code' => ['code' => 'XMAS-7KQ2MP4D', 'valid' => true],
        ];
    }

    /** @return array<int,string> */
    public function lines(): array
    {
        return array_column($this->calls, 'line');
    }
}

/** Contacts, segments, topics, suppressions, blocklist, campaigns, automations, templates, domain tracking. */
class ResourcesTest extends TestCase
{
    public function testContactsAndLists(): void
    {
        $q = new Recorder();
        $this->assertSame(3, $q->contacts->lists->list()[0]['contactCount']);
        $q->contacts->lists->create('Newsletter');
        $q->contacts->lists->update('l1', ['doubleOptIn' => true, 'doubleOptInRedirect' => null]);
        $q->contacts->lists->signupForm('l1');
        $q->contacts->lists->setSignupForm('l1', ['enabled' => true, 'origins' => ['https://acme.com']]);
        $q->contacts->lists->remove('l1');
        $q->contacts->list('l1', ['page' => 2, 'limit' => 50]);
        $q->contacts->create('l1', ['email' => 'a@acme.com', 'firstName' => 'Ada', 'metadata' => ['plan' => 'pro']]);
        $q->contacts->remove('l1', 'c1');
        $q->contacts->resendConfirmation('l1', 'c1');
        $this->assertSame([
            'GET /v1/contacts/lists',
            'POST /v1/contacts/lists',
            'PATCH /v1/contacts/lists/l1',
            'GET /v1/contacts/lists/l1/signup-form',
            'PUT /v1/contacts/lists/l1/signup-form',
            'DELETE /v1/contacts/lists/l1',
            'GET /v1/contacts/l1?page=2&limit=50',
            'POST /v1/contacts/l1',
            'DELETE /v1/contacts/l1/c1',
            'POST /v1/contacts/l1/c1/resend-confirmation',
        ], $q->lines());
        $this->assertSame(['name' => 'Newsletter'], $q->calls[1]['body']);
        $this->assertSame(['doubleOptIn' => true, 'doubleOptInRedirect' => null], $q->calls[2]['body']);
    }

    public function testSegmentsTopicsSuppressionsBlocklist(): void
    {
        $q = new Recorder();
        $rule = ['all' => [['field' => 'metadata.plan', 'op' => 'eq', 'value' => 'pro']]];
        $q->segments->list();
        $q->segments->create('Pro', $rule);
        $q->segments->update('s1', 'Pro users', $rule);
        $q->segments->fields();
        $q->segments->preview($rule);
        $q->segments->contacts('s1', ['limit' => 10]);
        $q->segments->remove('s1');
        $q->topics->list(['includeArchived' => true]);
        $q->topics->create(['name' => 'Offers']);
        $q->topics->update('t1', ['archived' => true]);
        $q->topics->optOuts('t1');
        $q->topics->remove('t1');
        $q->suppressions->list(['reason' => 'bounce', 'limit' => 20, 'email' => null]);
        $q->suppressions->create('x@acme.com');
        $q->suppressions->remove('x+tag@acme.com');
        $q->blocklist->list();
        $q->blocklist->create('spamtrap.example');
        $q->blocklist->remove('b1');
        $this->assertSame([
            'GET /v1/segments',
            'POST /v1/segments',
            'PUT /v1/segments/s1',
            'GET /v1/segments/fields',
            'POST /v1/segments/preview',
            'GET /v1/segments/s1/contacts?limit=10',
            'DELETE /v1/segments/s1',
            'GET /v1/topics?includeArchived=true',
            'POST /v1/topics',
            'PATCH /v1/topics/t1',
            'GET /v1/topics/t1/opt-outs',
            'DELETE /v1/topics/t1',
            'GET /v1/suppressions?reason=bounce&limit=20',
            'POST /v1/suppressions',
            'DELETE /v1/suppressions/x%2Btag%40acme.com',
            'GET /v1/blocklist',
            'POST /v1/blocklist',
            'DELETE /v1/blocklist/b1',
        ], $q->lines());
        $this->assertSame(['name' => 'Pro', 'rule' => $rule], $q->calls[1]['body']);
        $this->assertSame(['rule' => $rule], $q->calls[4]['body']);
        $this->assertSame(['pattern' => 'spamtrap.example'], $q->calls[16]['body']);
    }

    public function testCampaigns(): void
    {
        $q = new Recorder();
        $draft = ['listId' => 'l1', 'from' => 'Acme <news@mail.acme.com>', 'subject' => 'Hi', 'html' => '<p>Hi</p>'];
        $this->assertSame('b1', $q->campaigns->list()[0]['id']);
        $q->campaigns->create($draft + ['segmentId' => 's1', 'scheduledAt' => '2027-01-05T09:00:00Z'], ['idempotency_key' => 'launch-1']);
        $q->campaigns->get('b1');
        $q->campaigns->cancel('b1');
        $q->campaigns->preflight($draft);
        $q->campaigns->preview(['listId' => 'l1', 'topicId' => null]);
        $q->campaigns->test($draft + ['to' => 'me@acme.com']);
        $q->campaigns->recipients('b1', ['filter' => 'not_opened', 'limit' => 200]);
        $q->campaigns->recipient('b1', 'r1');
        $q->campaigns->sendTimeInsights(['days' => 30, 'tz' => 'Africa/Lagos']);
        $q->campaigns->planUsage();
        $this->assertSame([
            'GET /v1/broadcasts',
            'POST /v1/broadcasts',
            'GET /v1/broadcasts/b1',
            'POST /v1/broadcasts/b1/cancel',
            'POST /v1/broadcasts/preflight',
            'POST /v1/broadcasts/preview',
            'POST /v1/broadcasts/test',
            'GET /v1/broadcasts/b1/recipients?filter=not_opened&limit=200',
            'GET /v1/broadcasts/b1/recipients/r1',
            'GET /v1/broadcasts/insights/send-time?days=30&tz=Africa%2FLagos',
            'GET /v1/broadcasts/plan/usage',
        ], $q->lines());
        $this->assertSame(['Idempotency-Key' => 'launch-1'], $q->calls[1]['headers']);
        $this->assertSame([], $q->calls[4]['headers']);
        $this->assertSame('s1', $q->calls[1]['body']['segmentId']);
        $this->assertSame('me@acme.com', $q->calls[6]['body']['to']);
    }

    public function testHeldCampaignsLinksAndTemplates(): void
    {
        $q = new Recorder();
        $q->campaigns->resume('b1');
        $q->campaigns->links('b1');
        $q->campaigns->fromTemplate('tpl 1');
        $q->campaigns->create(['listId' => 'l1', 'from' => 'news@mail.acme.com', 'subject' => 'Hi', 'html' => '<p>Hi</p>', 'templateId' => 'tpl_1']);
        $this->assertSame([
            'POST /v1/broadcasts/b1/resume',
            'GET /v1/broadcasts/b1/links',
            'GET /v1/broadcasts/from-template/tpl%201',
            'POST /v1/broadcasts',
        ], $q->lines());
        $this->assertSame('tpl_1', $q->calls[3]['body']['templateId']);
    }

    public function testAutomations(): void
    {
        $q = new Recorder();
        $graph = [
            'name' => 'Welcome',
            'steps' => [
                ['key' => 't', 'type' => 'trigger', 'config' => ['on' => 'list', 'listId' => 'l1']],
                ['key' => 'e', 'type' => 'send_email', 'config' => ['template' => 'welcome', 'from' => 'a@mail.acme.com']],
            ],
            'connections' => [['from' => 't', 'to' => 'e']],
        ];
        $q->automations->list();
        $q->automations->create($graph);
        $q->automations->get('a1');
        $q->automations->update('a1', ['name' => 'Welcome v2']);
        $q->automations->enable('a1');
        $q->automations->disable('a1');
        $q->automations->duplicate('a1');
        $this->assertSame('run1', $q->automations->runs('a1', ['status' => 'running'])[0]['id']);
        $q->automations->stats('a1');
        $q->automations->test('a1', ['email' => 'me@acme.com', 'sendToMe' => true]);
        $q->automations->cancelRun('run1');
        $q->automations->archive('a1');
        $this->assertSame([
            'GET /v1/automations',
            'POST /v1/automations',
            'GET /v1/automations/a1',
            'PATCH /v1/automations/a1',
            'POST /v1/automations/a1/enable',
            'POST /v1/automations/a1/disable',
            'POST /v1/automations/a1/duplicate',
            'GET /v1/automations/a1/runs?status=running',
            'GET /v1/automations/a1/stats',
            'POST /v1/automations/a1/test',
            'POST /v1/automations/runs/run1/cancel',
            'POST /v1/automations/a1/archive',
        ], $q->lines());
        $this->assertSame($graph, $q->calls[1]['body']);
    }

    public function testTemplates(): void
    {
        $q = new Recorder();
        $q->templates->list();
        $this->assertSame('welcome', $q->templates->create(['slug' => 'welcome', 'name' => 'Welcome', 'subject' => 'Hi {{name}}', 'body' => '<p>Hi</p>'])['slug']);
        $this->assertSame('tp1', $q->templates->get('tp1')['id']);
        $q->templates->update('tp1', ['textBody' => null, 'layout' => null]);
        $this->assertSame('v1', $q->templates->versions('tp1')[0]['id']);
        $this->assertSame('<p/>', $q->templates->version('tp1', 'v1')['body']);
        $q->templates->stats('tp1', ['from' => '2026-12-01']);
        $q->templates->timeseries('tp1');
        $q->templates->remove('tp1');
        $this->assertSame([
            'GET /v1/templates',
            'POST /v1/templates',
            'GET /v1/templates/tp1',
            'PUT /v1/templates/tp1',
            'GET /v1/templates/tp1/versions',
            'GET /v1/templates/tp1/versions/v1',
            'GET /v1/templates/tp1/stats?from=2026-12-01',
            'GET /v1/templates/tp1/stats/timeseries',
            'DELETE /v1/templates/tp1',
        ], $q->lines());
        $this->assertSame(['textBody' => null, 'layout' => null], $q->calls[3]['body']);
    }

    public function testDomainTracking(): void
    {
        $q = new Recorder();
        $q->domains->status('d1');
        $q->domains->setTracking('d1', false);
        $q->domains->setTrackingDomain('d1', 'links.acme.com');
        $q->domains->verifyTrackingDomain('d1');
        $q->domains->removeTrackingDomain('d1');
        $q->domains->shareRecords('d1', ['email' => 'it@acme.com']);
        $this->assertSame([
            'GET /v1/domains/d1/status',
            'PATCH /v1/domains/d1/tracking',
            'PUT /v1/domains/d1/tracking-domain',
            'POST /v1/domains/d1/tracking-domain/verify',
            'DELETE /v1/domains/d1/tracking-domain',
            'POST /v1/domains/d1/share-records',
        ], $q->lines());
        $this->assertSame(['enabled' => false], $q->calls[1]['body']);
        $this->assertSame(['trackingDomain' => 'links.acme.com'], $q->calls[2]['body']);
    }

    public function testImportNeedsAFileAndConsent(): void
    {
        $q = new Recorder();
        $this->expectException(\InvalidArgumentException::class);
        $q->contacts->import('l1', ['csv' => "email\na@acme.com\n"]);
    }

    public function testEmailAdditions(): void
    {
        $q = new Recorder();
        $q->emails->send([
            'from' => 'a@acme.com', 'to' => 'b@x.com', 'cc' => ['c@x.com'], 'bcc' => 'd@x.com',
            'replyTo' => ['r1@acme.com', 'r2@acme.com'], 'headers' => ['X-Ref' => '1'], 'topicId' => 't1',
            'subject' => 'Hi', 'html' => '<p>Hi</p>',
        ]);
        $q->emails->reschedule('e1', new \DateTimeImmutable('2027-01-02T03:04:05Z'));
        $q->emails->attachments('e1');
        $q->emails->share('e1', ['expiresInHours' => 4]);
        $this->assertSame([
            'POST /v1/emails/send',
            'PATCH /v1/emails/e1',
            'GET /v1/emails/e1/attachments',
            'POST /v1/emails/e1/share',
        ], $q->lines());
        $this->assertSame(['X-Ref' => '1'], $q->calls[0]['body']['headers']);
        $this->assertSame(['scheduledAt' => '2027-01-02T03:04:05+00:00'], $q->calls[1]['body']);
        $this->assertSame(['expiresInHours' => 4], $q->calls[3]['body']);
    }

    public function testKeysTemplatesSuppressionsDomainsAdditions(): void
    {
        $q = new Recorder();
        $q->apiKeys->rename('k1', 'Staging');
        $this->assertSame('tp1', $q->templates->publish('tp1')['id']);
        $q->templates->duplicate('tp1', ['slug' => 'welcome-v2']);
        $q->suppressions->createMany(['a@x.com', 'b@x.com']);
        $q->suppressions->removeMany(['a@x.com']);
        $q->domains->records('d1');
        $q->domains->records('d1', ['check' => true]);
        $this->assertSame([
            'PATCH /v1/keys/k1',
            'POST /v1/templates/tp1/publish',
            'POST /v1/templates/tp1/duplicate',
            'POST /v1/suppressions/batch',
            'POST /v1/suppressions/batch/remove',
            'GET /v1/domains/d1/records',
            'GET /v1/domains/d1/records?check=true',
        ], $q->lines());
        $this->assertSame(['name' => 'Staging'], $q->calls[0]['body']);
        $this->assertSame(['emails' => ['a@x.com', 'b@x.com']], $q->calls[3]['body']);
    }

    public function testCampaignDraftsAndPaging(): void
    {
        $q = new Recorder();
        $this->assertSame([['id' => 'b1']], $q->campaigns->list(['limit' => 10, 'after' => 'b0']));
        $q->campaigns->createDraft(['name' => 'Feb', 'listId' => 'l1'], ['idempotency_key' => 'k-1']);
        $q->campaigns->updateDraft('b1', ['subject' => 'Hello', 'segmentId' => null]);
        $q->campaigns->duplicate('b1');
        $q->campaigns->sendDraft('b1', ['scheduledAt' => '2027-01-02T09:00:00Z'], ['idempotency_key' => 'k-2']);
        $q->campaigns->deleteDraft('b1');
        $this->assertSame([
            'GET /v1/broadcasts?limit=10&after=b0',
            'POST /v1/broadcasts/drafts',
            'PATCH /v1/broadcasts/b1',
            'POST /v1/broadcasts/b1/duplicate',
            'POST /v1/broadcasts/b1/send',
            'DELETE /v1/broadcasts/b1',
        ], $q->lines());
        $this->assertSame(['Idempotency-Key' => 'k-1'], $q->calls[1]['headers']);
        $this->assertSame(['subject' => 'Hello', 'segmentId' => null], $q->calls[2]['body']);
        $this->assertSame(['Idempotency-Key' => 'k-2'], $q->calls[4]['headers']);
    }

    public function testAccountContactsPropertiesImportsRequestLogs(): void
    {
        $q = new Recorder();
        $q->contacts->listAll(['email' => 'ada', 'unsubscribed' => false, 'limit' => 50]);
        $q->contacts->retrieve('ada@x.com');
        $q->contacts->add(['email' => 'ada@x.com', 'listIds' => ['l1', 'l2']]);
        $q->contacts->update('c1', ['metadata' => ['plan' => null], 'unsubscribed' => true]);
        $q->contacts->addToList('c1', 'l1');
        $q->contacts->removeFromList('c1', 'l1');
        $q->contacts->segments('c1');
        $q->contacts->delete('c1');
        $q->contacts->list('l1', ['after' => 'c9', 'limit' => 20]);
        $q->contacts->properties->list();
        $q->contacts->properties->create(['key' => 'plan', 'type' => 'string']);
        $q->contacts->properties->update('p1', 'Billing plan');
        $q->contacts->properties->remove('p1');
        $q->contacts->imports->list(['limit' => 5]);
        $q->contacts->imports->get('i1');
        $q->requestLogs->list(['status' => '4xx', 'method' => 'POST', 'apiKeyId' => 'k1']);
        $q->requestLogs->get('req1');
        $this->assertSame([
            'GET /v1/contacts?email=ada&unsubscribed=false&limit=50',
            'GET /v1/contacts/ada%40x.com',
            'POST /v1/contacts',
            'PATCH /v1/contacts/c1',
            'POST /v1/contacts/c1/lists/l1',
            'DELETE /v1/contacts/c1/lists/l1',
            'GET /v1/contacts/c1/segments',
            'DELETE /v1/contacts/c1',
            'GET /v1/contacts/l1?after=c9&limit=20',
            'GET /v1/contacts/properties',
            'POST /v1/contacts/properties',
            'PATCH /v1/contacts/properties/p1',
            'DELETE /v1/contacts/properties/p1',
            'GET /v1/contacts/imports?limit=5',
            'GET /v1/contacts/imports/i1',
            'GET /v1/request-logs?status=4xx&method=POST&apiKeyId=k1',
            'GET /v1/request-logs/req1',
        ], $q->lines());
        $this->assertSame(['email' => 'ada@x.com', 'listIds' => ['l1', 'l2']], $q->calls[2]['body']);
        $this->assertSame(['description' => 'Billing plan'], $q->calls[11]['body']);
    }

    public function testPurchases(): void
    {
        $q = new Recorder();
        $r = $q->purchases->report(['orderId' => '1001', 'amount' => 15000, 'email' => 'ada@acme.com', 'code' => 'XMAS-7KQ2MP4D']);
        $this->assertFalse($r['duplicate']);
        $page = $q->purchases->list(['campaignId' => 'bc_1', 'limit' => 10]);
        $this->assertTrue($page['has_more']);
        $this->assertSame('x1', $page['data'][0]['id']);
        $this->assertSame('1001', $q->purchases->get('order #7')['orderId']);
        $q->purchases->refund('1001');
        $this->assertSame([
            'POST /v1/purchases',
            'GET /v1/purchases?campaignId=bc_1&limit=10',
            'GET /v1/purchases/order%20%237',
            'POST /v1/purchases/1001/refund',
        ], $q->lines());
        $this->assertSame('XMAS-7KQ2MP4D', $q->calls[0]['body']['code']);
    }

    public function testOffers(): void
    {
        $q = new Recorder();
        $q->offers->create(['name' => 'Xmas', 'kind' => 'generated', 'prefix' => 'XMAS']);
        $this->assertSame('x1', $q->offers->list(['includeArchived' => true])[0]['id']);
        $this->assertSame('of_1', $q->offers->get('of_1')['id']);
        $q->offers->update('of_1', ['archived' => true, 'expiresAt' => null]);
        $q->offers->uploadCodes('of_1', ['A1B2C3', 'D4E5F6']);
        $this->assertTrue($q->offers->listCodes('of_1', ['status' => 'available', 'limit' => 100])['has_more']);
        $this->assertTrue($q->offers->checkCode(' xmas-7kq2mp4d ')['valid']);
        $q->offers->redeemCode('XMAS-7KQ2MP4D', ['orderId' => '1001']);
        $q->campaigns->create(['listId' => 'l1', 'from' => 'a@acme.com', 'subject' => 'Gift', 'html' => '{{offerCode}}', 'offerId' => 'of_1']);
        $this->assertSame([
            'POST /v1/offers',
            'GET /v1/offers?includeArchived=true',
            'GET /v1/offers/of_1',
            'PATCH /v1/offers/of_1',
            'POST /v1/offers/of_1/codes',
            'GET /v1/offers/of_1/codes?status=available&limit=100',
            'GET /v1/offers/codes/xmas-7kq2mp4d',
            'POST /v1/offers/codes/XMAS-7KQ2MP4D/redeem',
            'POST /v1/broadcasts',
        ], $q->lines());
        $this->assertSame(['archived' => true, 'expiresAt' => null], $q->calls[3]['body']);
        $this->assertSame(['codes' => ['A1B2C3', 'D4E5F6']], $q->calls[4]['body']);
        $this->assertSame(['orderId' => '1001'], $q->calls[7]['body']);
        $this->assertSame('of_1', $q->calls[8]['body']['offerId']);
    }
}
