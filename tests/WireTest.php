<?php

declare(strict_types=1);

namespace Quolle\Tests;

use PHPUnit\Framework\TestCase;
use Quolle\Client;
use Quolle\QuolleException;

/**
 * Against a real HTTP server (PHP's built-in one): the multipart upload, the
 * CSV export, and empty JSON objects. PHP's own multipart parser reads the
 * upload, as a real server would.
 */
class WireTest extends TestCase
{
    /** @var resource|null */
    private static $server;
    private static string $dir;
    private static int $port;

    public static function setUpBeforeClass(): void
    {
        self::$dir = sys_get_temp_dir() . '/quolle-wire-' . bin2hex(random_bytes(4));
        mkdir(self::$dir);
        $probe = stream_socket_server('tcp://127.0.0.1:0');
        self::$port = (int) substr(strrchr(stream_socket_get_name($probe, false), ':'), 1);
        fclose($probe);
        $cmd = [PHP_BINARY, '-S', '127.0.0.1:' . self::$port, __DIR__ . '/server/router.php'];
        $env = ['QUOLLE_TEST_DIR' => self::$dir] + getenv();
        self::$server = proc_open($cmd, [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes, null, $env);
        for ($i = 0; $i < 50; $i++) {
            $c = @fsockopen('127.0.0.1', self::$port);
            if ($c) {
                fclose($c);
                return;
            }
            usleep(100000);
        }
        self::fail('the test server did not start');
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$server) {
            proc_terminate(self::$server);
            proc_close(self::$server);
        }
    }

    private function client(): Client
    {
        return new Client('qle_test', ['base_url' => 'http://127.0.0.1:' . self::$port, 'max_retries' => 0]);
    }

    private function reply(int $status, string $type, string $body, bool $binary = false): void
    {
        file_put_contents(self::$dir . '/reply.json', json_encode([$status, $type, $binary ? base64_encode($body) : $body, $binary]));
    }

    public function testReportReturnsTheFileBytesUntouched(): void
    {
        $pdf = "%PDF-1.7\n\x00\xff\x10 binary";
        $this->reply(200, 'application/pdf', $pdf, true);
        $this->assertSame($pdf, $this->client()->campaigns->report('b1', ['format' => 'xlsx', 'tz' => 'Europe/London']));
        $this->assertSame('/v1/broadcasts/b1/report?format=xlsx&tz=Europe%2FLondon', $this->seen()['uri']);
        $this->assertSame('*/*', $this->seen()['accept']);
    }

    public function testARefusedResumeSaysWhy(): void
    {
        $this->reply(402, 'application/json', (string) json_encode(['code' => 'subscription_past_due', 'error' => 'Pay first']));
        try {
            $this->client()->campaigns->resume('b1');
            $this->fail('expected a QuolleException');
        } catch (QuolleException $e) {
            $this->assertSame('subscription_past_due', $e->errorCode);
            $this->assertSame(402, $e->statusCode);
        }
    }

    /** @return array<string,mixed> */
    private function seen(): array
    {
        return json_decode(file_get_contents(self::$dir . '/seen.json'), true);
    }

    public function testImportSendsMultipartFromAFile(): void
    {
        $csv = "email,first_name\na@acme.com,Ada\nb@acme.com,Bo\n";
        $path = self::$dir . '/customers.csv';
        file_put_contents($path, $csv);
        $this->reply(200, 'application/json', json_encode(['imported' => 2, 'message' => 'Imported 2 contacts']));

        $result = $this->client()->contacts->import('l1', ['file' => $path, 'consent' => 'customers', 'typos' => 'fix']);

        $this->assertSame(2, $result['imported']);
        $seen = $this->seen();
        $this->assertSame(['POST', '/v1/contacts/l1/import', 'Bearer qle_test'], [$seen['method'], $seen['uri'], $seen['auth']]);
        $this->assertStringStartsWith('multipart/form-data; boundary=', $seen['type']);
        $this->assertSame(['consent' => 'customers', 'typos' => 'fix'], $seen['post']);
        $this->assertSame(['name' => 'customers.csv', 'type' => 'text/csv', 'content' => $csv], $seen['files']['file']);
    }

    public function testImportFromContentsSurfacesConsentRequired(): void
    {
        $this->reply(400, 'application/json', json_encode(['code' => 'consent_required', 'error' => 'Tell us how they agreed']));
        try {
            $this->client()->contacts->import('l1', ['csv' => "email\na@acme.com\n", 'consent' => 'customers']);
            $this->fail('expected a QuolleException');
        } catch (QuolleException $e) {
            $this->assertSame('consent_required', $e->errorCode);
            $this->assertSame(400, $e->statusCode);
        }
        $this->assertSame('contacts.csv', $this->seen()['files']['file']['name']);
        $this->assertSame(['consent' => 'customers'], $this->seen()['post']);
    }

    public function testExportRecipientsReturnsCsvText(): void
    {
        $this->reply(200, 'text/csv; charset=utf-8', "email,status\na@acme.com,delivered\n");
        $csv = $this->client()->campaigns->exportRecipients('b1', ['filter' => 'not_opened']);
        $this->assertSame("email,status\na@acme.com,delivered\n", $csv);
        $this->assertSame('/v1/broadcasts/b1/recipients/export?filter=not_opened', $this->seen()['uri']);
    }

    public function testEmptyMapsGoOutAsJsonObjectsAtAnyDepth(): void
    {
        $this->reply(200, 'application/json', '{}');
        $q = $this->client();

        $q->segments->preview([]);
        $this->assertSame('{"rule":{}}', $this->seen()['raw']);

        $q->automations->create([
            'name' => 'W',
            'steps' => [['key' => 't', 'type' => 'trigger', 'config' => []]],
            'connections' => [],
        ]);
        // An empty step config is an object; the empty connections list stays a list.
        $this->assertSame(
            '{"name":"W","steps":[{"key":"t","type":"trigger","config":{}}],"connections":[]}',
            $this->seen()['raw']
        );

        $q->contacts->create('l1', ['email' => 'a@acme.com', 'metadata' => []]);
        $this->assertSame('{"email":"a@acme.com","metadata":{}}', $this->seen()['raw']);

        // A whole body with nothing in it is `{}` too: the API reads `[]` as invalid.
        $q->campaigns->sendDraft('b1');
        $this->assertSame('{}', $this->seen()['raw']);
        $q->emails->share('e1');
        $this->assertSame('{}', $this->seen()['raw']);
    }

    public function testExportErrorIsStillAQuolleError(): void
    {
        $this->reply(404, 'application/json', json_encode(['code' => 'not_found', 'error' => 'Campaign not found']));
        $this->expectException(QuolleException::class);
        $this->client()->campaigns->exportRecipients('nope');
    }
}
