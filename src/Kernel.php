<?php

namespace Wiznetic\Kernel;

class Kernel
{
    protected static array   $hooks     = [];
    protected static array   $listeners = [];
    protected static ?object $ctx       = null;

    // -------------------------------------------------------------------------
    // Standalone lifecycle hooks
    // -------------------------------------------------------------------------

    public static function before(string $step, callable|string $cb): void
    {
        self::$hooks['before'][$step][] = $cb;
    }

    public static function on(string $step, callable|string $cb): void
    {
        self::$hooks['on'][$step][] = $cb;
    }

    public static function after(string $step, callable|string $cb): void
    {
        self::$hooks['after'][$step][] = $cb;
    }

    // -------------------------------------------------------------------------
    // Event listener — returns Listing for influence chaining
    // -------------------------------------------------------------------------

    public static function listen(string $eventClass, string $handler): Listing
    {
        self::$listeners[$eventClass][] = $handler;
        return new Listing($eventClass, $handler);
    }

    // -------------------------------------------------------------------------
    // Dispatch custom event
    // -------------------------------------------------------------------------

    public static function dispatch(object $event): object
    {
        $class = get_class($event);

        if (self::$ctx !== null) {
            self::$ctx->events[$class] = $event;
        }

        foreach (self::$listeners[$class] ?? [] as $handler) {
            $start = microtime(true);
            (new $handler())->handle($event);
            Trace::record('dispatch', $class, $handler, microtime(true) - $start);

            if ($event instanceof Event && $event->isPropagationStopped()) {
                break;
            }
        }

        return $event;
    }

    // -------------------------------------------------------------------------
    // Trace
    // -------------------------------------------------------------------------

    public static function trace(bool $enabled = true): void
    {
        $enabled ? Trace::enable() : Trace::disable();
    }

    public static function getTrace(): array
    {
        return Trace::get();
    }

    // -------------------------------------------------------------------------
    // Main lifecycle
    // -------------------------------------------------------------------------

    public static function handle(mixed $request = null): void
    {
        self::$ctx = (object) [
            'request'  => $request,
            'response' => null,
            'data'     => [],
            'events'   => [],
        ];

        foreach (['request', 'process', 'response'] as $step) {
            self::run('before', $step);
            self::run('on',     $step);
            self::run('after',  $step);
        }
    }

    // -------------------------------------------------------------------------

    protected static function run(string $phase, string $step): void
    {
        foreach (self::$hooks[$phase][$step] ?? [] as $cb) {
            $start = microtime(true);

            is_string($cb)
                ? $cb::boot(self::$ctx)
                : $cb(self::$ctx);

            Trace::record($phase, $step, is_string($cb) ? $cb : 'closure', microtime(true) - $start);
        }
    }
}
