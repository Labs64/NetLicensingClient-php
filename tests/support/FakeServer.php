<?php

namespace NetLicensing\Tests;

use NetLicensing\Constants;
use NetLicensing\Context;
use RuntimeException;

/**
 * A fake NetLicensing server on PHP's built-in web server. Queue responses with respond(), run the code under test
 * against context(), then inspect requests().
 */
final class FakeServer
{
    private static $process = null;
    private static string $dir;
    private static int $port;

    public static function start(): void
    {
        if (self::$process) {
            return;
        }

        self::$dir = sys_get_temp_dir() . '/netlicensing-fake-' . getmypid();
        @mkdir(self::$dir);
        self::$port = self::freePort();

        self::$process = proc_open(
            [PHP_BINARY, '-S', '127.0.0.1:' . self::$port, __DIR__ . '/router.php'],
            [0 => ['pipe', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
            $pipes, null, ['FAKE_SERVER_DIR' => self::$dir] + getenv()
        );

        for ($i = 0; $i < 100; $i++) {
            $socket = @fsockopen('127.0.0.1', self::$port);
            if ($socket) {
                fclose($socket);
                register_shutdown_function([self::class, 'stop']);
                return;
            }
            usleep(50000);
        }

        throw new RuntimeException('The fake server did not start');
    }

    public static function stop(): void
    {
        if (self::$process) {
            proc_terminate(self::$process);
            proc_close(self::$process);
            self::$process = null;
            array_map('unlink', glob(self::$dir . '/*'));
            @rmdir(self::$dir);
        }
    }

    public static function reset(): void
    {
        @unlink(self::$dir . '/requests.jsonl');
        file_put_contents(self::$dir . '/responses.json', '[]');
    }

    public static function baseUrl(): string
    {
        return 'http://127.0.0.1:' . self::$port . '/core/v2/rest';
    }

    public static function context(): Context
    {
        return (new Context())
            ->setBaseUrl(self::baseUrl())
            ->setSecurityMode(Constants::BASIC_AUTHENTICATION)
            ->setUsername('vendor')
            ->setPassword('secret');
    }

    public static function respond(int $status, ?string $body = '', ?string $contentType = 'application/json', float $delay = 0): void
    {
        $queue = json_decode(file_get_contents(self::$dir . '/responses.json'), true);
        $queue[] = ['status' => $status, 'body' => (string)$body, 'contentType' => $contentType, 'delay' => $delay];
        file_put_contents(self::$dir . '/responses.json', json_encode($queue));
    }

    /**
     * Queues a 200 response with NetLicensing items. Each item is [type, [name => value, ...], [lists]].
     */
    public static function respondItems(array $items, array $paging = []): void
    {
        self::respond(200, json_encode(Json::envelope($items, [], $paging)));
    }

    /**
     * @return array[] the recorded requests, oldest first: method, path, query, body, headers, params
     */
    public static function requests(): array
    {
        $file = self::$dir . '/requests.jsonl';
        if (!is_file($file)) {
            return [];
        }

        return array_map(function (string $line) {
            $request = json_decode($line, true);
            $request['params'] = Json::parseQuery($request['method'] === 'POST' ? $request['body'] : $request['query']);
            return $request;
        }, file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));
    }

    public static function lastRequest(): array
    {
        $requests = self::requests();
        return end($requests);
    }

    private static function freePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $port = (int)substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);
        return $port;
    }
}
