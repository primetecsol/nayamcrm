<?php

declare(strict_types=1);

namespace Primetecsol\PhpHookSystem;

/**
 * Hookable trait - adds WordPress-style hook capabilities to any class.
 *
 * Classes using this trait get their own isolated Hooks instance and
 * can register, fire, and manage actions and filters directly.
 *
 * @package Primetecsol\PhpHookSystem
 */
trait Hookable
{
    private ?Hooks $hooks = null;

    /**
     * Lazily initialize the Hooks instance.
     */
    private function hooks(): Hooks
    {
        return $this->hooks ??= new Hooks();
    }

    // -----------------------------------------------------------------------
    //  Filters
    // -----------------------------------------------------------------------

    public function addFilter(string $tag, callable $functionToAdd, int $priority = 10, int $acceptedArgs = 1): bool
    {
        return $this->hooks()->addFilter($tag, $functionToAdd, $priority, $acceptedArgs);
    }

    public function removeFilter(string $tag, callable $functionToRemove, int $priority = 10): bool
    {
        return $this->hooks()->removeFilter($tag, $functionToRemove, $priority);
    }

    public function removeAllFilters(string $tag, int|bool $priority = false): bool
    {
        return $this->hooks()->removeAllFilters($tag, $priority);
    }

    public function hasFilter(string $tag, callable|false $functionToCheck = false): bool|int
    {
        return $this->hooks()->hasFilter($tag, $functionToCheck);
    }

    public function applyFilters(string $tag, mixed $value, mixed ...$args): mixed
    {
        return $this->hooks()->applyFilters($tag, $value, ...$args);
    }

    public function applyFiltersRefArray(string $tag, array $args): mixed
    {
        return $this->hooks()->applyFiltersRefArray($tag, $args);
    }

    // -----------------------------------------------------------------------
    //  Actions
    // -----------------------------------------------------------------------

    public function addAction(string $tag, callable $functionToAdd, int $priority = 10, int $acceptedArgs = 1): bool
    {
        return $this->hooks()->addAction($tag, $functionToAdd, $priority, $acceptedArgs);
    }

    public function hasAction(string $tag, callable|false $functionToCheck = false): bool|int
    {
        return $this->hooks()->hasAction($tag, $functionToCheck);
    }

    public function removeAction(string $tag, callable $functionToRemove, int $priority = 10): bool
    {
        return $this->hooks()->removeAction($tag, $functionToRemove, $priority);
    }

    public function removeAllActions(string $tag, int|bool $priority = false): bool
    {
        return $this->hooks()->removeAllActions($tag, $priority);
    }

    public function doAction(string $tag, mixed ...$args): void
    {
        $this->hooks()->doAction($tag, ...$args);
    }

    public function doActionRefArray(string $tag, array $args): void
    {
        $this->hooks()->doActionRefArray($tag, $args);
    }

    public function didAction(string $tag): int
    {
        return $this->hooks()->didAction($tag);
    }

    // -----------------------------------------------------------------------
    //  Helpers
    // -----------------------------------------------------------------------

    public function currentFilter(): string
    {
        return $this->hooks()->currentFilter();
    }

    public function doingFilter(?string $tag = null): bool
    {
        return $this->hooks()->doingFilter($tag);
    }

    /**
     * Forward snake_case WordPress-style calls to the Hooks instance.
     */
    public function __call(string $name, array $arguments): mixed
    {
        if ($this->hooks !== null && method_exists($this->hooks, $name)) {
            return $this->hooks->$name(...$arguments);
        }

        // Try snake_case via Hooks::__call
        try {
            return $this->hooks()->$name(...$arguments);
        } catch (\BadMethodCallException) {
            // Re-throw with our class name
            throw new \BadMethodCallException(
                sprintf('Method %s::%s does not exist.', static::class, $name)
            );
        }
    }
}
