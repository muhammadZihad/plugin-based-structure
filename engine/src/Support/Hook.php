<?php

declare(strict_types=1);

namespace Acme\Engine\Support;

use Illuminate\Support\Facades\Event;

/**
 * WordPress-style hook facade on top of Laravel's event dispatcher.
 *
 * Actions: fire-and-forget notifications. Listeners receive args, return values ignored.
 * Filters: synchronous value transformation. Listeners must return the (possibly modified) value.
 */
final class Hook
{
    /** Fire an action (no return). */
    public static function action(string $name, mixed ...$args): void
    {
        Event::dispatch('hook.action:'.$name, $args);
    }

    /** Subscribe to an action. */
    public static function onAction(string $name, callable|string $listener, int $priority = 10): void
    {
        Event::listen('hook.action:'.$name, $listener);
        // priority is reserved for future ordering; Laravel listens FIFO per subscription
        unset($priority);
    }

    /**
     * Apply a filter: pipe $value through all subscribers. Extra args passed as context.
     */
    public static function filter(string $name, mixed $value, mixed ...$context): mixed
    {
        $results = Event::dispatch('hook.filter:'.$name, [$value, $context], halt: false);

        foreach ((array) $results as $r) {
            if ($r !== null) {
                $value = $r;
            }
        }

        return $value;
    }

    /**
     * Subscribe to a filter. The listener receives ($value, $context[]) and must return the new value.
     */
    public static function onFilter(string $name, callable|string $listener, int $priority = 10): void
    {
        Event::listen('hook.filter:'.$name, $listener);
        unset($priority);
    }
}
