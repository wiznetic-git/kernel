<?php

namespace Wiznetic\Kernel;

class Listing
{
    public function __construct(
        private string $eventClass,
        private string $handler
    ) {}

    public function before(string $step, string|callable $receive = 'all'): static
    {
        Kernel::before($step, $this->wrap($receive, 'before', $step));
        return $this;
    }

    public function on(string $step, string|callable $receive = 'all'): static
    {
        Kernel::on($step, $this->wrap($receive, 'on', $step));
        return $this;
    }

    public function after(string $step, string|callable $receive = 'all'): static
    {
        Kernel::after($step, $this->wrap($receive, 'after', $step));
        return $this;
    }

    // -------------------------------------------------------------------------

    private function wrap(string|callable $receive, string $phase, string $step): callable
    {
        $handler    = $this->handler;
        $eventClass = $this->eventClass;

        return function (object $ctx) use ($handler, $eventClass, $receive, $phase, $step): void {
            $event = $ctx->events[$eventClass] ?? null;
            $args  = $this->resolve($receive, $ctx, $event);

            $start = microtime(true);
            (new $handler())->handle(...$args);
            Trace::record($phase, $step, $handler, microtime(true) - $start);
        };
    }

    private function resolve(string|callable $receive, object $ctx, mixed $event): array
    {
        if (is_callable($receive)) {
            $result = $receive($ctx, $event);
            return is_array($result) ? $result : [$result];
        }

        return match ($receive) {
            'ctx'   => [$ctx],
            'event' => [$event],
            default => [$ctx, $event], // 'all'
        };
    }
}
