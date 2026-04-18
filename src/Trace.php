<?php

namespace Wiznetic\Kernel;

class Trace
{
    private static array $log     = [];
    private static bool  $enabled = false;

    public static function enable(): void  { self::$enabled = true; }
    public static function disable(): void { self::$enabled = false; }
    public static function isEnabled(): bool { return self::$enabled; }

    public static function record(string $phase, string $step, string $handler, float $duration): void
    {
        if (!self::$enabled) return;

        self::$log[] = [
            'phase'    => $phase,
            'step'     => $step,
            'handler'  => $handler,
            'duration' => round($duration * 1000, 3), // ms
            'at'       => microtime(true),
        ];
    }

    public static function get(): array  { return self::$log; }
    public static function clear(): void { self::$log = []; }
}
