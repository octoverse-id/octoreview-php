<?php

declare(strict_types=1);

namespace Octoverse\Octoreview\Tests\Integration;

use Octoverse\Octoreview\Client;
use Octoverse\Octoreview\ClientOptions;
use PHPUnit\Framework\TestCase;

/**
 * An application server that runs PHP on the CLI (RoadRunner, Laravel Octane) copies request
 * headers into $_SERVER, so a visitor's `Proxy` header arrives as HTTP_PROXY. Guzzle before 7.19.1
 * obeyed it, and sent `http` requests, the service key included, to the visitor's proxy
 * (GHSA-jxpx-53gf-mvvw). Real sockets on this machine, so it runs with the integration suite;
 * ClientTest checks the same choice offline.
 */
final class ProxyTest extends TestCase
{
    /** @var list<resource> */
    private array $servers = [];

    /** @var list<string> */
    private array $logs = [];

    protected function tearDown(): void
    {
        unset($_SERVER['HTTP_PROXY']);
        foreach ($this->servers as $server) {
            proc_terminate($server);
            proc_close($server);
        }
        array_map(unlink(...), $this->logs);
    }

    public function testAVisitorsProxyHeaderNeverReceivesARequest(): void
    {
        [$destination, $received] = $this->serve();
        [$attacker, $stolen] = $this->serve();
        $_SERVER['HTTP_PROXY'] = $attacker;

        $client = new Client($destination, 'ocr_live_secret', 'example', (new ClientOptions())->withApplication('storefront'));
        $client->entities()->get('e-1');
        $client->media()->uploadBytes('r-1', 'bytes', 'image/png');

        self::assertSame('', file_get_contents($stolen));
        $lines = explode("\n", trim((string) file_get_contents($received)));
        self::assertSame('GET /api/v1/entities/e-1', $lines[0]);
        self::assertContains('PUT /storage/key.png', $lines, 'the upload client has its own proxy setting');
        self::assertCount(4, $lines);
    }

    /** @return array{0: string, 1: string} the base URL and the request log */
    private function serve(): array
    {
        $probe = stream_socket_server('tcp://127.0.0.1:0');
        self::assertIsResource($probe);
        $address = (string) stream_socket_get_name($probe, false);
        fclose($probe);
        $log = (string) tempnam(sys_get_temp_dir(), 'octoreview-proxy-');
        $this->logs[] = $log;
        $null = ['file', '/dev/null', 'w'];
        $server = proc_open([PHP_BINARY, '-S', $address, dirname(__DIR__) . '/Support/http-server.php'], [1 => $null, 2 => $null], $pipes, null, ['REQUEST_LOG' => $log]);
        self::assertIsResource($server);
        $this->servers[] = $server;
        for ($i = 0; $i < 100; $i++) {
            $socket = @stream_socket_client("tcp://{$address}", $errno, $error, 0.1);
            if ($socket !== false) {
                fclose($socket);

                return ["http://{$address}", $log];
            }
            usleep(20_000);
        }
        self::fail("the test server at {$address} did not start");
    }
}
