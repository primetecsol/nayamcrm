# PHP Hook System

A WordPress-style hook system (actions and filters) for PHP 8.4+ applications. Fully typed, zero dependencies, with a standalone class and a reusable trait.

## Installation

```bash
composer require primetecsol/php-hook-system
```

## Quick Start

```php
<?php

require 'vendor/autoload.php';

use Primetecsol\PhpHookSystem\Hooks;

$hooks = new Hooks();

// --- Actions ---
$hooks->addAction('user.registered', function (string $email) {
    echo "Send welcome email to: $email\n";
});

$hooks->doAction('user.registered', 'user@example.com');

// --- Filters ---
$hooks->addFilter('post.title', function (string $title) {
    return strtoupper($title);
});

echo $hooks->applyFilters('post.title', 'hello world'); // HELLO WORLD
```

## Usage

### Actions

Actions allow you to hook into events at specific points in your code.

```php
$hooks->addAction('init', callback: $callback, priority: 10, acceptedArgs: 1);

// Fire the action
$hooks->doAction('init');

// With arguments
$hooks->addAction('post.saved', function (int $postId, string $title) {
    echo "Post #{$postId} saved: {$title}\n";
}, acceptedArgs: 2);

$hooks->doAction('post.saved', 42, 'My Title');

// Check if action was fired
$count = $hooks->didAction('post.saved'); // 1

// Remove an action
$hooks->removeAction('init', $callback);
$hooks->removeAllActions('init');
```

### Filters

Filters modify values before they are returned. The callback receives the value and must return it (possibly modified).

```php
$hooks->addFilter('post.content', fn (string $content) => nl2br($content));

$content = $hooks->applyFilters('post.content', "Line 1\nLine 2");
// Line 1<br />Line 2
```

Filters with multiple arguments:

```php
$hooks->addFilter('post.excerpt', function (string $excerpt, int $length, string $more) {
    return strlen($excerpt) > $length
        ? substr($excerpt, 0, $length) . $more
        : $excerpt;
}, acceptedArgs: 3);

echo $hooks->applyFilters('post.excerpt', $text, 100, '...');
```

### Priority

Lower priority numbers execute first. Same priority callbacks execute in registration order.

```php
$hooks->addFilter('title', fn (string $t) => $t . ' [A] ', priority: 10);
$hooks->addFilter('title', fn (string $t) => $t . ' [B] ', priority: 5);
$hooks->addFilter('title', fn (string $t) => $t . ' [C] ', priority: 10);

echo $hooks->applyFilters('title', 'start');
// start [B] [A] [C]
```

### The "all" Hook

Register a callback to `'all'` to fire on every action and filter:

```php
$hooks->addAction('all', function (string $tag, mixed ...$args) {
    error_log("Hook fired: {$tag}");
});
```

## Hookable Trait

Use the `Hookable` trait to add hook capabilities to any class with an isolated hook instance.

```php
<?php

use Primetecsol\PhpHookSystem\Hookable;

class MyPlugin
{
    use Hookable;

    public function boot(): void
    {
        $this->addAction('init', $this->onInit(...));
        $this->addFilter('template.path', fn (string $path) => __DIR__ . $path);
    }

    public function onInit(): void
    {
        $this->doAction('myplugin.ready');
    }
}

$plugin = new MyPlugin();
$plugin->boot();
$plugin->doAction('init');
```

## WordPress-Style Syntax

If you prefer the WordPress snake_case style, both the class and trait support it via `__call`:

```php
$hooks->add_action('wp_loaded', $callback);
$hooks->do_action('wp_loaded', $arg);

$hooks->add_filter('the_title', $callback, 10, 1);
$value = $hooks->apply_filters('the_title', $value);

$hooks->remove_action('wp_loaded', $callback);
$hooks->remove_all_filters('some_hook');
$hooks->has_action('init');
```

## API Reference

| Method | Description |
|--------|-------------|
| `addAction()` | Register an action callback |
| `doAction()` | Execute action callbacks |
| `removeAction()` | Remove a specific action callback |
| `removeAllActions()` | Remove all action callbacks for a tag |
| `hasAction()` | Check if an action is registered |
| `didAction()` | Get the number of times an action was fired |
| `addFilter()` | Register a filter callback |
| `applyFilters()` | Apply filter callbacks to a value |
| `removeFilter()` | Remove a specific filter callback |
| `removeAllFilters()` | Remove all filter callbacks for a tag |
| `hasFilter()` | Check if a filter is registered |
| `currentFilter()` | Get the current filter/action being processed |
| `doingFilter()` | Check if a filter/action is currently being processed |

## Requirements

- PHP 8.4 or higher

## License

[MIT](LICENSE)
