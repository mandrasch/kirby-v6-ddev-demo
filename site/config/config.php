<?php

use Dotenv\Dotenv;

// Load .env values before Kirby parses the configuration.
// Copy .env.local.example (DDEV) or .env.production.example (server)
// to .env; an optional .env.local overrides values from .env.
// Based on the Kirby Baukasten setup:
// https://github.com/tobimori/kirby-baukasten/blob/main/site/config/config.php
Dotenv::createImmutable(
    dirname(__DIR__, 2),
    ['.env', '.env.local'],
    false
)->safeLoad();

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        $value = getenv($key);

        return $value !== false
            ? $value
            : $_ENV[$key] ?? $_SERVER[$key] ?? $default;
    }
}

// Site URL. Inside a DDEV container IS_DDEV_PROJECT is always set and
// DDEV_PRIMARY_URL carries the URL of this checkout's own project —
// `name:` is omitted from .ddev/config.yaml, so each checkout's project
// name is its folder name and no .env edit is needed per checkout.
// Outside DDEV (production deploys) APP_URL from .env is used instead.
$isDdev = env('IS_DDEV_PROJECT') === 'true';
$appUrl = $isDdev
    ? (env('DDEV_PRIMARY_URL') ?: null)
    : (env('APP_URL') ?: null);
$debug = filter_var(env('KIRBY_DEBUG', false), FILTER_VALIDATE_BOOLEAN);

// Environment switch: `production` on the server, `local` in development.
// Kirby's own convention would be host-suffixed config files
// (config.example.com.php) or a config/env.php; this project standardizes
// on .env instead, so a single variable carries the environment.
// Defaults to `production` — a server that forgets to set the variable
// gets caching, the safe direction.
$environment = env('KIRBY_ENVIRONMENT', 'production');
$isProduction = $environment === 'production';

// SEO defaults. The canonical base is only set when a site URL is
// configured (DDEV_PRIMARY_URL in DDEV, APP_URL elsewhere), so a missing
// environment variable never produces an empty canonical URL.
$seoOptions = [
    'locale' => 'en_US',
];

if ($appUrl !== null) {
    $seoOptions['canonical'] = ['base' => $appUrl];
}

// Sidebar entries for the channel pages link to those pages' own Panel
// views (pages/<slug>), like the Blog posts entry. They appear only once
// the seeded page exists and highlight while that view (or one of its
// sub-pages) is open.
$channelEntry = function (string $slug): array {
    return [
        'link' => 'pages/' . $slug,
        'current' => fn (string|null $current): bool =>
            preg_match('#^panel/pages/' . $slug . '(/|\+|$)#', kirby()->path()) === 1,
        'menu' => fn (...$args): bool =>
            kirby()->page($slug) !== null,
    ];
};

return [
    'debug' => $debug,
    'url' => $appUrl,
    // Full-page cache in production. Kirby flushes it automatically
    // when content changes in the Panel. Once Staticache ships Kirby 6
    // support (see README TODO), it replaces this file-based cache.
    'cache' => [
        'pages' => [
            'active' => $isProduction,
        ],
    ],
    // SEO plugin (tobimori/kirby-seo). Canonical, locale and the generated
    // metadata are configured here; the Panel tab is added per blueprint.
    'tobimori.seo' => $seoOptions,
    'panel' => [
        'menu' => [
            // The site area's two views (see the panel-views plugin),
            // each with its own sidebar entry: "Site" opens /panel/site
            // on its Overview tab (placeholder; then the site title and
            // Metadata & SEO); the Pages
            // tab is not offered there. "Pages" opens /panel/pages, the
            // pages list without a tab bar. Both are plain links into
            // the core site area, so the native permissions apply
            // unchanged — editors see read-only forms
            // (`site.update: false`). The path checks keep both entries
            // dark while a page view is open (page views belong to the
            // site area too and highlight their own entries, e.g.
            // "Offices"), with one exception: "Pages" also highlights on
            // top-level page views that have no entry of their own
            // (e.g. pages/test-page) — the same rule that adds the
            // "Pages" breadcrumb crumb in the panel-views plugin. Channel
            // pages (pages/blog, pages/projects, …) keep highlighting
            // their own entry. The id `site-settings` is custom; `site`
            // is the core menu entry, relabeled here.
            'site-settings' => [
                'label' => 'Site',
                'icon'  => 'home',
                'link'  => 'site',
                'current' => fn (string|null $current): bool =>
                    preg_match('#^panel/site(/|$)#', kirby()->path()) === 1,
            ],
            'site' => [
                'label' => 'Pages',
                'icon'  => 'page',
                'link'  => 'pages',
                'current' => function (string|null $current): bool {
                    // the Pages view itself or a top-level page view
                    if (preg_match('#^panel/pages(/[^/]+)?$#', kirby()->path()) !== 1) {
                        return false;
                    }

                    // a page view with its own entry (a channel page)
                    // highlights that entry instead
                    foreach (kirby()->option('panel.menu', []) as $entry) {
                        if (
                            is_array($entry) === true &&
                            ($entry['link'] ?? null) !== 'pages' &&
                            ($entry['current'] ?? null) instanceof Closure &&
                            $entry['current']($current) === true
                        ) {
                            return false;
                        }
                    }

                    return true;
                },
            ],
            // Channel pages (projects, references, offices, products).
            // Each entry links to the channel page's own Panel view —
            // the page blueprint carries the Drafts / In Review /
            // Published lists, the same workflow as the blog posts.
            'projects' => [
                'label' => 'Projects',
                'icon'  => 'box',
                ...$channelEntry('projects'),
            ],
            'references' => [
                'label' => 'References',
                'icon'  => 'bookmark',
                ...$channelEntry('references'),
            ],
            'offices' => [
                'label' => 'Offices',
                'icon'  => 'pin',
                ...$channelEntry('offices'),
            ],
            'products' => [
                'label' => 'Products',
                'icon'  => 'cart',
                ...$channelEntry('products'),
            ],
            // Links to the blog page's Panel view once it exists.
            // Required pages like the blog channel are seeded once via
            // the README commands — not through this menu.
            'blog' => [
                'icon'  => 'book',
                'label' => 'Blog posts',
                'link'  => 'pages/blog',
                'current' => fn (string|null $current): bool =>
                    preg_match('#^panel/pages/blog(/|\+|$)#', kirby()->path()) === 1,
                'menu' => fn (...$args): bool =>
                    kirby()->page('blog') !== null,
            ],
            '-',
            // Plugin areas. Access is denied per role in
            // site/blueprints/users/editor.yml; entries whose plugin is
            // not installed are skipped automatically.
            'retour',
            'backups',
            'seo',
            '-',
            'users',
            'system',
        ],
    ],
];
