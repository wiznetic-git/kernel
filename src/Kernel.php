<?php

namespace Wiznetic\Kernel;

use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Nyholm\Psr7\Response;

class Kernel
{
    protected static array $hooks = [];

    public static function before(string $event, callable $cb): void
    {
        self::$hooks['before'][$event][] = $cb;
    }

    public static function on(string $event, callable $cb): void
    {
        self::$hooks['on'][$event][] = $cb;
    }

    public static function after(string $event, callable $cb): void
    {
        self::$hooks['after'][$event][] = $cb;
    }

    public static function handle(ServerRequestInterface $request): ResponseInterface
    {
        $ctx = (object)[
            'request' => $request,
            'response' => null,
            'data' => []
        ];

        $events = ['request', 'process', 'response'];

        foreach ($events as $event) {
            self::run('before', $event, $ctx);
            self::run('on', $event, $ctx);
            self::run('after', $event, $ctx);
        }

        return $ctx->response ?? new Response(404, [], 'Not Found');
    }

    protected static function run(string $phase, string $event, object $ctx): void
    {
        foreach (self::$hooks[$phase][$event] ?? [] as $cb) {
            $cb($ctx);
        }
    }
}
