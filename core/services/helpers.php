<?php

declare(strict_types=1);

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('raw')) {
    function raw(string $value): string
    {
        return $value;
    }
}

if (!function_exists('route')) {
    /**
     * Stage 1: routes are plain paths, no named-route registry yet.
     * Kept as a helper so templates already call route('/path') and won't
     * need editing when named routes are introduced.
     */
    function route(string $path): string
    {
        return $path;
    }
}

if (!function_exists('t')) {
    /**
     * @param array<string, string> $replacements
     */
    function t(string $key, array $replacements = []): string
    {
        return \Stratum\Core\Translator::get($key, $replacements);
    }
}

if (!function_exists('sharedPartial')) {
    /**
     * Absolute path to a cross-module template partial under
     * core/templates/partials/ — the Contribution Cards card partials
     * (video-card.php etc.) started as users-module-only, then needed
     * to be `include`d from video/gallery/downloads/articles/links'
     * own templates too once their public listing pages became
     * per-contributor card grids (Part 3) — promoted to this shared
     * location once a second module actually needed them, same
     * "promote once a real second consumer exists" discipline
     * Slug::make()/AccountExportService already established. __DIR__ is
     * this file's own location (core/services/), fixed regardless of
     * which module's template calls it — not the caller's directory.
     */
    function sharedPartial(string $name): string
    {
        return dirname(__DIR__) . '/templates/partials/' . $name;
    }
}
