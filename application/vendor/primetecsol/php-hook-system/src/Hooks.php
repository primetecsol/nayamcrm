<?php

declare(strict_types=1);

namespace Primetecsol\PhpHookSystem;

/**
 * WordPress-style Hooks System (Actions & Filters) for PHP 8.4+
 *
 * Provides a WordPress-like plugin API with actions and filters,
 * fully typed for modern PHP 8.4 applications.
 *
 * @package Primetecsol\PhpHookSystem
 */
class Hooks
{
    /**
     * Registered filters.
     *
     * @var array<string, array<int, array<string, array{function: callable, accepted_args: int}>>>
     */
    private array $filters = [];

    /**
     * Tracks which filter tags have been sorted.
     *
     * @var array<string, true>
     */
    private array $mergedFilters = [];

    /**
     * Tracks how many times each action has been fired.
     *
     * @var array<string, int>
     */
    private array $actionCounts = [];

    /**
     * Stack of currently active filter/action tags.
     *
     * @var array<int, string>
     */
    private array $currentFilter = [];

    /**
     * Add a filter callback.
     */
    public function addFilter(
        string   $tag,
        callable $functionToAdd,
        int      $priority = 10,
        int      $acceptedArgs = 1,
    ): bool {
        $idx = $this->buildUniqueId($tag, $functionToAdd, $priority);

        $this->filters[$tag][$priority][$idx] = [
            'function' => $functionToAdd,
            'accepted_args' => $acceptedArgs,
        ];

        unset($this->mergedFilters[$tag]);

        return true;
    }

    /**
     * Remove a specific filter callback.
     */
    public function removeFilter(
        string   $tag,
        callable $functionToRemove,
        int      $priority = 10,
    ): bool {
        $idx = $this->buildUniqueId($tag, $functionToRemove, $priority);

        $exists = isset($this->filters[$tag][$priority][$idx]);

        if ($exists) {
            unset($this->filters[$tag][$priority][$idx]);

            if (empty($this->filters[$tag][$priority])) {
                unset($this->filters[$tag][$priority]);
            }

            unset($this->mergedFilters[$tag]);
        }

        return $exists;
    }

    /**
     * Remove all filter callbacks for a tag, optionally at a specific priority.
     */
    public function removeAllFilters(string $tag, int|bool $priority = false): bool
    {
        if (isset($this->filters[$tag])) {
            if ($priority !== false && isset($this->filters[$tag][$priority])) {
                unset($this->filters[$tag][$priority]);
            } else {
                unset($this->filters[$tag]);
            }
        }

        unset($this->mergedFilters[$tag]);

        return true;
    }

    /**
     * Check if a filter (or specific callback) is registered.
     *
     * @return bool|int Returns true if any callback is registered, or the priority of a specific callback.
     */
    public function hasFilter(string $tag, callable|false $functionToCheck = false): bool|int
    {
        $has = !empty($this->filters[$tag]);

        if ($functionToCheck === false || !$has) {
            return $has;
        }

        $idx = $this->buildUniqueId($tag, $functionToCheck, false);

        if ($idx === '') {
            return false;
        }

        foreach (array_keys($this->filters[$tag]) as $priority) {
            if (isset($this->filters[$tag][$priority][$idx])) {
                return $priority;
            }
        }

        return false;
    }

    /**
     * Apply registered filter callbacks to a value.
     */
    public function applyFilters(string $tag, mixed $value, mixed ...$args): mixed
    {
        // Fire the special 'all' hook first
        if (isset($this->filters['all'])) {
            $this->currentFilter[] = $tag;
            $this->callAllHook([$tag, $value, ...$args]);
        }

        if (!isset($this->filters[$tag])) {
            if (isset($this->filters['all'])) {
                array_pop($this->currentFilter);
            }

            return $value;
        }

        if (!isset($this->filters['all'])) {
            $this->currentFilter[] = $tag;
        }

        $this->sortFilters($tag);

        $filteredValue = $value;

        foreach ($this->filters[$tag] as $priority => $callbacks) {
            foreach ($callbacks as $callback) {
                if ($callback['function'] !== null) {
                    $filteredArgs = [$filteredValue, ...$args];
                    $filteredValue = $callback['function'](
                        ...array_slice($filteredArgs, 0, $callback['accepted_args'])
                    );
                }
            }
        }

        array_pop($this->currentFilter);

        return $filteredValue;
    }

    /**
     * Apply filter callbacks using an array of arguments.
     */
    public function applyFiltersRefArray(string $tag, array $args): mixed
    {
        // Fire the special 'all' hook first
        if (isset($this->filters['all'])) {
            $this->currentFilter[] = $tag;
            $this->callAllHook([$tag, ...$args]);
        }

        if (!isset($this->filters[$tag])) {
            if (isset($this->filters['all'])) {
                array_pop($this->currentFilter);
            }

            return $args[0] ?? null;
        }

        if (!isset($this->filters['all'])) {
            $this->currentFilter[] = $tag;
        }

        $this->sortFilters($tag);

        $value = $args[0] ?? null;

        foreach ($this->filters[$tag] as $priority => $callbacks) {
            foreach ($callbacks as $callback) {
                if ($callback['function'] !== null) {
                    $value = $callback['function'](
                        ...array_slice($args, 0, $callback['accepted_args'])
                    );
                    $args[0] = $value;
                }
            }
        }

        array_pop($this->currentFilter);

        return $value;
    }

    // -----------------------------------------------------------------------
    //  Actions
    // -----------------------------------------------------------------------

    /**
     * Register an action callback.
     */
    public function addAction(
        string   $tag,
        callable $functionToAdd,
        int      $priority = 10,
        int      $acceptedArgs = 1,
    ): bool {
        return $this->addFilter($tag, $functionToAdd, $priority, $acceptedArgs);
    }

    /**
     * Check if an action (or specific callback) is registered.
     *
     * @return bool|int
     */
    public function hasAction(string $tag, callable|false $functionToCheck = false): bool|int
    {
        return $this->hasFilter($tag, $functionToCheck);
    }

    /**
     * Remove an action callback.
     */
    public function removeAction(string $tag, callable $functionToRemove, int $priority = 10): bool
    {
        return $this->removeFilter($tag, $functionToRemove, $priority);
    }

    /**
     * Remove all action callbacks for a tag.
     */
    public function removeAllActions(string $tag, int|bool $priority = false): bool
    {
        return $this->removeAllFilters($tag, $priority);
    }

    /**
     * Execute all callbacks registered for an action.
     */
    public function doAction(string $tag, mixed ...$args): void
    {
        $this->actionCounts[$tag] = ($this->actionCounts[$tag] ?? 0) + 1;

        // Fire the special 'all' hook first
        if (isset($this->filters['all'])) {
            $this->currentFilter[] = $tag;
            $this->callAllHook([$tag, ...$args]);
        }

        if (!isset($this->filters[$tag])) {
            if (isset($this->filters['all'])) {
                array_pop($this->currentFilter);
            }

            return;
        }

        if (!isset($this->filters['all'])) {
            $this->currentFilter[] = $tag;
        }

        $this->sortFilters($tag);

        foreach ($this->filters[$tag] as $priority => $callbacks) {
            foreach ($callbacks as $callback) {
                if ($callback['function'] !== null) {
                    $callback['function'](
                        ...array_slice($args, 0, $callback['accepted_args'])
                    );
                }
            }
        }

        array_pop($this->currentFilter);
    }

    /**
     * Execute action callbacks using an array of arguments.
     */
    public function doActionRefArray(string $tag, array $args): void
    {
        $this->actionCounts[$tag] = ($this->actionCounts[$tag] ?? 0) + 1;

        // Fire the special 'all' hook first
        if (isset($this->filters['all'])) {
            $this->currentFilter[] = $tag;
            $this->callAllHook([$tag, ...$args]);
        }

        if (!isset($this->filters[$tag])) {
            if (isset($this->filters['all'])) {
                array_pop($this->currentFilter);
            }

            return;
        }

        if (!isset($this->filters['all'])) {
            $this->currentFilter[] = $tag;
        }

        $this->sortFilters($tag);

        foreach ($this->filters[$tag] as $priority => $callbacks) {
            foreach ($callbacks as $callback) {
                if ($callback['function'] !== null) {
                    $callback['function'](
                        ...array_slice($args, 0, $callback['accepted_args'])
                    );
                }
            }
        }

        array_pop($this->currentFilter);
    }

    /**
     * Get the number of times an action has been fired.
     */
    public function didAction(string $tag): int
    {
        return $this->actionCounts[$tag] ?? 0;
    }

    // -----------------------------------------------------------------------
    //  Helpers
    // -----------------------------------------------------------------------

    /**
     * Get the name of the current filter/action being processed.
     */
    public function currentFilter(): string
    {
        $filter = end($this->currentFilter);

        return $filter !== false ? $filter : '';
    }

    /**
     * Check if a filter/action is currently being processed.
     */
    public function doingFilter(?string $tag = null): bool
    {
        if ($tag === null) {
            return !empty($this->currentFilter);
        }

        return in_array($tag, $this->currentFilter, true);
    }

    /**
     * WordPress-style snake_case method aliases via __call.
     *
     * Maps WordPress-style method names (e.g., add_action, apply_filters)
     * to the camelCase versions.
     *
     * @param string  $name
     * @param array<int, mixed> $arguments
     * @return mixed
     */
    public function __call(string $name, array $arguments): mixed
    {
        $map = [
            'add_filter'           => 'addFilter',
            'remove_filter'        => 'removeFilter',
            'remove_all_filters'   => 'removeAllFilters',
            'has_filter'           => 'hasFilter',
            'apply_filters'        => 'applyFilters',
            'apply_filters_ref_array' => 'applyFiltersRefArray',
            'add_action'           => 'addAction',
            'has_action'           => 'hasAction',
            'remove_action'        => 'removeAction',
            'remove_all_actions'   => 'removeAllActions',
            'do_action'            => 'doAction',
            'do_action_ref_array'  => 'doActionRefArray',
            'did_action'           => 'didAction',
            'current_filter'       => 'currentFilter',
            'doing_filter'         => 'doingFilter',
        ];

        if (isset($map[$name])) {
            return $this->{$map[$name]}(...$arguments);
        }

        throw new \BadMethodCallException(
            sprintf('Method %s::%s does not exist.', static::class, $name)
        );
    }

    // -----------------------------------------------------------------------
    //  Private Helpers
    // -----------------------------------------------------------------------

    /**
     * Build a unique ID for a callback to prevent duplicates.
     */
    private function buildUniqueId(string $tag, callable $function, int|false $priority): string
    {
        if (is_string($function)) {
            return $function;
        }

        if (is_object($function)) {
            // Closures / invocable objects
            return spl_object_hash($function);
        }

        if (is_array($function)) {
            if (is_object($function[0])) {
                return spl_object_hash($function[0]) . $function[1];
            }

            if (is_string($function[0])) {
                return $function[0] . '::' . $function[1];
            }
        }

        return spl_object_hash($function);
    }

    /**
     * Fire the special 'all' hook with the given arguments.
     */
    private function callAllHook(array $args): void
    {
        if (!isset($this->filters['all'])) {
            return;
        }

        $this->sortFilters('all');

        foreach ($this->filters['all'] as $priority => $callbacks) {
            foreach ($callbacks as $callback) {
                if ($callback['function'] !== null) {
                    $callback['function'](
                        ...array_slice($args, 0, $callback['accepted_args'])
                    );
                }
            }
        }
    }

    /**
     * Sort filters by priority for a given tag (if not already sorted).
     */
    private function sortFilters(string $tag): void
    {
        if (!isset($this->mergedFilters[$tag])) {
            ksort($this->filters[$tag]);
            $this->mergedFilters[$tag] = true;
        }
    }
}
