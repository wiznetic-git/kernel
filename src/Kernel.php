<?php

namespace Wiznetic\Kernel;

class Kernel
{
    protected static array $hooks     = [];
    protected static array $listeners = [];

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

    public static function handle(mixed $request = null): void
    {
        $ctx = (object)[
            'request'  => $request,
            'response' => null,
            'data'     => []
        ];

        $events = ['request', 'process', 'response'];

        foreach ($events as $event) {
            self::run('before', $event, $ctx);
            self::run('on', $event, $ctx);
            self::run('after', $event, $ctx);
        }
    }

    // -------------------------------------------------------------------------
    // Custom events
    // -------------------------------------------------------------------------

    public static function listen(string $eventClass, string $handler): void
    {
        self::$listeners[$eventClass][] = $handler;
    }

    public static function dispatch(object $event): object
    {
        $class = get_class($event);

        foreach (self::$listeners[$class] ?? [] as $handler) {
            (new $handler())->handle($event);

            if ($event instanceof Event && $event->isPropagationStopped()) {
                break;
            }
        }

        return $event;
    }

    // -------------------------------------------------------------------------

    protected static function run(string $phase, string $event, object $ctx): void
    {
        foreach (self::$hooks[$phase][$event] ?? [] as $cb) {
            $cb($ctx);
        }
    }
}
