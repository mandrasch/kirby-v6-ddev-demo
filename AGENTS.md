# Agent guidelines

These rules apply to this Kirby 6 Composerkit project. They are requirements,
not style suggestions.

## Project layout

- `public/` is the web root (`index.php`, `.htaccess`, `media/`, `dist/`).
- `data/` contains content, accounts, cache, logs, sessions and the license.
- `site/` contains blueprints, templates, snippets, config and plugins.
- `vendor/` contains Composer dependencies, including the CMS in
  `vendor/getkirby/cms` (`"kirby-cms-path": false`).

There is no root `kirby/` directory. Never add one.

## Content

- Content lives in `data/storage/content/` and MUST NOT be committed to Git.
- Accounts, runtime files, the license and `public/media/` MUST NOT be
  committed either.
- The repository ships no demo content. Required pages (Home, Blog, Error,
  Projects, References, Offices, Products) are seeded with the bash commands
  documented in the README ("Create the required pages") before the first
  Panel visit; all other pages are created in the Panel.
- Back up production content separately; Git only versions code.

## Dependencies and updates

- PHP dependencies are managed by Composer. `composer.lock` is the source of
  truth.
- `vendor/`, the CMS in `vendor/getkirby/cms`, and Composer-installed plugins in
  `site/plugins/` are generated. Never edit or commit them.
- Update with `composer update` (or `composer update getkirby/cms`), review the
  lock diff and commit `composer.json` / `composer.lock`.
- Do not use `kirby upgrade`, `kirby plugin:install` or the Panel update button;
  they bypass Composer.

## Blueprints — required

All Panel configuration MUST use the Kirby 6 blueprint model described in
<https://getkirby.com/releases/6/blueprints>. Legacy syntax is auto-converted,
but new and edited blueprints MUST use the v6 format.

### 1. Define every field once

- Define each field exactly once under the root `fields:` key of a blueprint.
- `tabs`, `columns` and `sections` MUST only reference fields by name; they MUST
  NOT contain field definitions (`type:`, nested `fields:`).
- Shared fields MUST live in `site/blueprints/fields/<name>.yml` and be pulled
  in with `extends: fields/<name>` or the `name: fields/<name>` shorthand.
- Fields that appear on more than one model (e.g. the shared `blocks` field in
  `fields/blocks.yml`) MUST NOT be copy-pasted between page blueprints.

### 2. Lists are fields

- Use `pagelist`, `filelist`, `info` and `stats`.
- `sections:` with `type: pages|files|info|stats` MUST NOT be used.
- Use `pagepicker`, `filepicker` and `userpicker`. `pages`, `files` and `users`
  are deprecated aliases and MUST NOT be used as field types.
- List fields never store content and MUST NOT be treated as content fields.

### 3. No blueprint presets

- `preset: page`, `preset: pages` and `preset: files` no longer exist.
  Write the full blueprint instead.

### 4. Shared fields stay context-free

- A blueprint in `site/blueprints/fields/` MUST NOT hardcode a concrete page
  (`parent: kirby.page("...")`, `query: page("...")`, etc.).
- Queries that target a specific page MUST be set in the blueprint that uses the
  field, never in the shared field definition.

### 5. Layout

- Use keyed columns with an explicit width, referencing field names:

  ```yaml
  columns:
    main:
      width: 2/3
      fields:
        - blocks
    sidebar:
      width: 1/3
      fields:
        - date
  ```

- Wrap fields in `columns` only when a multi-column layout is needed.

### 6. Blueprint, template and snippet must stay in sync

- Every field defined in a page blueprint MUST be rendered by its template or a
  snippet, or be removed from the blueprint.
- Every value read in a template MUST exist in the corresponding blueprint.
- Every block blueprint in `site/blueprints/blocks/<type>.yml` MUST have a
  matching `site/snippets/blocks/<type>.php`.
- Sorting MUST match: the `sortBy` of a `pagelist` (e.g. the blog lists in
  `site/blueprints/pages/blog.yml`) and the frontend sort MUST use the same
  key and direction.
- The required-pages seed commands in the README's install instructions
  mirror the blueprints. Whenever a required page's slug, template, intended
  status or the set of required pages itself changes in a blueprint, the
  README commands MUST be updated in the same change. Check them in every
  change that touches `site/blueprints/pages/*`.

### 7. Panel navigation

- The built-in site view (`/panel/site`, titled **Dashboard** via the
  blueprint title in `site/blueprints/site.yml`) and the Pages view
  (`/panel/pages`) both render the same site model and the same
  blueprint, which stays the single source of truth: its first tab
  (**Pages**) holds the pages overview (the `pages` pagelist field),
  followed by a placeholder **Overview** tab, **Settings** (the site
  title) and the SEO plugin's tab.
  The local plugin `site/plugins/panel-views` registers both views and
  only picks the tabs of each by name, in its own order: `/panel/pages`
  shows the Pages tab alone (no tab bar), is titled "Pages" (not
  editable — the site title is changed in the Site view) and reads
  "Site > Pages" in
  the breadcrumb; `/panel/site` shows Overview,
  Settings and Metadata & SEO and opens on the Overview placeholder.
  The sidebar entries in
  `site/config/config.php` are the navigation: **Pages** links to
  `pages`, **Site** links to `site`. Renaming a tab in `site.yml` MUST be
  mirrored in the plugin — a renamed tab silently drops out of its view.
  The plugin overrides `tabs()`, `tab()` and the page view's `breadcrumb()`
  of Kirby's `@unstable` Panel PHP layer: check both views and a page view
  after every `composer update getkirby/cms`.
  Channel entries do NOT
  link to site views — they link to the channel pages' own Panel views
  (`pages/<slug>`). Do not create a content page just to get a Panel menu
  entry.
- Page-view breadcrumbs: a top-level page without a sidebar entry of its
  own reads "Site > Pages > <Page>", and the **Pages** sidebar entry
  highlights on it. Channel pages, which have a `panel.menu` entry linking
  to their view, keep Kirby's default ("Site > Projects" for the channel
  page, "Site > Projects > <Entry>" for its entries) and highlight their
  own entry. Both rules are derived from `site/config/config.php` (any
  menu entry linking to `pages/<slug>`), so a channel set change needs no
  plugin edit.
- The Blog menu entry and the four channel entries (Projects, References,
  Offices, Products) link to their pages' Panel views (`pages/blog`,
  `pages/projects`, …) and are defined in `site/config/config.php`. Each only
  appears once its target page exists; each channel page's blueprint carries
  the Drafts / In Review / Published lists.
- Required pages (Home, Blog, Error, Projects, References, Offices, Products)
  are seeded with the bash commands in the README ("Create the required
  pages") before the first Panel visit — locally and, identically, on the
  server's first deployment via SSH. The commands are blueprint-coupled; see
  the sync rule in section 6.
- Deletion of the blog page is locked for everyone (`options.delete: false`):
  it is the channel that carries all posts and the target of the Blog posts
  sidebar entry — deleting it would orphan the whole posts workflow. The four
  channel pages (Projects, References, Offices, Products) share the same lock
  for the same reason: their sidebar entries link to them directly. The site
  view deliberately does NOT offer creating the required
  pages — recovery is re-running the seed commands.
  Creation rights stay admin-only via the role map (`options.create`) as
  defense in depth; editors can neither create nor delete the channel page,
  they just work within it (create and edit posts). Role restrictions MUST use
  native options, not custom hooks or custom dialogs.
- In practice only one page with the `blog` template exists, and likewise
  only one page per channel template (`projects`, `references`, `offices`,
  `products`). Do not create additional pages with these templates.
- If a content page is ever used as a Panel utility, it MUST use a reserved slug,
  be explicitly `Status: unlisted`, be locked with `options`, be neutralised on
  the frontend and be excluded from the pages cache.

## Review checklist

- [ ] no field defined more than once
- [ ] no `sections:`, no presets, no deprecated field aliases
- [ ] shared `fields/` blueprints contain no hardcoded page queries
- [ ] blueprint ↔ template ↔ snippet coverage verified
- [ ] panel-views tab names match the tabs in `site.yml` (`pages`, `overview`, `settings`, `seo`)
- [ ] Panel `sortBy` equals frontend sort
- [ ] README seed commands match the required-page blueprints
- [ ] no content, accounts, runtime, license, media or vendor files committed
