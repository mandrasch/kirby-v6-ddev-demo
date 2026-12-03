# Kirby v6 DDEV demo

A small Kirby v6 project based on the official [getkirby/composerkit](https://github.com/getkirby/composerkit). It adds a blog section, a blocks-based page builder, Vite + Tailwind CSS and DDEV configuration. It is inspired by other templates like [tobimori/kirby-baukasten](https://github.com/tobimori/kirby-baukasten).

Made by a developer who worked with Craft CMS beforehand.

![panel screenshot](screenshot1-v2.png)

![panel screenshot blog](screenshot2-v2.png)

🚧 This is work in progress 🚧

## TODO

- [ ] Implement good content blocks builder, use JS support for block rendering? (e.g. test image gallery)
- [ ] Decide between Writer or textarea
- [ ] Menu integration (plugin?)
- [ ] Let reviewers check for best practice
- [ ] Verify deployment works (GitHub action)
- [ ] Add Staticache back once [2.2.0](https://github.com/getkirby/staticache/pull/45) ships Kirby 6 support — then install it with Composer and replace the `cache.pages` fallback from the [Caching](#caching) section.
- [ ] Replace `tobimori/kirby-seo ^3.0@rc` with the stable release once it ships.
- [x] Site-level settings and the SEO defaults have their own sidebar entry: the local `mandrasch/panel-views` plugin serves the Pages view (`/panel/pages`, the pages list without a tab bar) and the Site view (`/panel/site`, opened on an Overview placeholder; tab bar with Overview / Settings / Metadata & SEO) — see the [Plugins](#plugins) table.
- [ ] compare SEO solutions, e.g. https://github.com/bnomei/kirby-seo
- [ ] multi-language; or not needed? enable optionally?
- [ ] simplestats?
- [ ] cookie consent?
- [ ] Log viewer: re-check if a logging + log viewer combo (e.g. kirbylog + periscope) is useful to inspect `error.log`-style logs; if so, wire `kirbylog()` to actual error events first (both removed — nothing ever wrote a log file).
- [ ] Sub-pages: if a section page should really have children, the sidebar pagelist on its blueprint (configured correctly this time: `status: all` + blueprint `create:`) plus frontend rendering is the follow-up. A sidebar link to any page's Panel view stays possible via a `panel.menu` entry (same pattern as the Blog posts entry).
- [ ] Blog channel page: consider adding content fields (intro text) for editors.
- [ ] `num: date` vs `num: datetime` for posts — same-day posts share a day-level sorting number.
- [ ] Frontend polish: responsive images for image blocks (`srcset` + `thumbs` config, `loading="lazy"`, `width`/`height`).
- [ ] Add a favicon.
- [ ] `home.php` duplicates `default.php`; the page title `<h1>` can double up with a first headline block.
- [ ] `blog.php`: filter listed children by the `blog-post` template.
- [ ] Localized date output — `F j, Y` is English-only.
- [ ] Blog post `author` field: default to the current user.
- [ ] AGENTS.md rule 1 violation (accepted for now, discuss later): the item blueprints (`blog-post`, `project`, `reference`, `office`, `product`) repeat the shared `date`, `author`, `tags` and `files` fields instead of extending `fields/*` — decide whether to extract them into shared field blueprints or relax the rule.

### Try Kirby for free

You can try Kirby on your local machine or on a test server as long as you need to make sure it is the right tool for your next project. … and when you're convinced, [buy your license](https://getkirby.com/buy).

## Quick start

### 1. Install dependencies

```bash
git clone git@github.com:mandrasch/kirby-v6-ddev-demo.git && \
cd kirby-v6-ddev-demo && \
cp .env.local.example .env && \
ddev start && \
ddev composer install && \
ddev npm install && \
ddev npm run build
```

The environment files and the checkout-derived project URL are explained in [Behind the quick start](#behind-the-quick-start).

### 2. Create the required pages

```bash
mkdir -p data/storage/content/0_home && printf 'Title: Home\n\n----\n\nUuid: home\n' > data/storage/content/0_home/home.txt
mkdir -p data/storage/content/blog && printf 'Title: Blog\n\n----\n\nUuid: blog\n' > data/storage/content/blog/blog.txt
mkdir -p data/storage/content/error && printf 'Title: Page not found\n\n----\n\nUuid: error\n\n----\n\nText: The requested page could not be found.\n' > data/storage/content/error/error.txt
mkdir -p data/storage/content/projects && printf 'Title: Projects\n\n----\n\nUuid: projects\n' > data/storage/content/projects/projects.txt
mkdir -p data/storage/content/references && printf 'Title: References\n\n----\n\nUuid: references\n' > data/storage/content/references/references.txt
mkdir -p data/storage/content/offices && printf 'Title: Offices\n\n----\n\nUuid: offices\n' > data/storage/content/offices/offices.txt
mkdir -p data/storage/content/products && printf 'Title: Products\n\n----\n\nUuid: products\n' > data/storage/content/products/products.txt
```

Roles and page creation rights are explained in [Behind the quick start](#behind-the-quick-start).

### 3. Claim your admin user

Open the panel to create your admin user:

- `ddev launch /panel`

### 4. View your site

To view your site, run `Vite` ...

```bash
ddev npm run dev
```

... and open your site:

- `ddev launch`

This will open https://kirby-v6-ddev-demo.ddev.site in your browser. Have fun!

## Technical documentation

### Behind the quick start

**Environment files.** Two committed templates cover the two contexts: `.env.local.example` for local DDEV development and `.env.production.example` for production servers (see [Deployment](#deployment)). Copy the matching one to `.env` — gitignored and never deployed. An optional `.env.local` overrides single values per checkout; it loads after `.env`, e.g. to flip `KIRBY_ENVIRONMENT` for a cache test (see [Caching](#caching)).

**Multi-checkout friendly.** `name:` is omitted from the tracked `.ddev/config.yaml`, so each checkout's DDEV project — and its URL, `https://<folder-name>.ddev.site` — is derived from the checkout folder's name (keep folder names hostname-safe: lowercase letters, numbers, dashes). Inside DDEV, `site/config/config.php` reads the site URL from DDEV's `DDEV_PRIMARY_URL` (`IS_DDEV_PROJECT` is always set in a container), so the local `.env` needs no `APP_URL` and a second checkout works out of the box. Outside DDEV, `APP_URL` from `.env` is used.

**No seeding needed for roles.** The `editor` role exists automatically — every file in `site/blueprints/users/*.yml` registers a role. Users themselves are created in the Panel: the first one becomes the admin, an editor can be added afterwards (Users area → Add).

**Creation rights.** Both admins and editors can create generic **Default** pages from the **Pages** view (`/panel/pages`). The required **Home**, **Blog**, **Error**, **Projects**, **References**, **Offices** and **Products** pages are never created in the Panel: they are seeded with the commands in [Create the required pages](#2-create-the-required-pages), and recovery means re-running them (locally or via SSH on the server). The channel pages (**Blog**, **Projects**, **References**, **Offices** and **Products**) themselves stay locked (creation admin-only as defense in depth, deletion locked for everyone).

**Why do I need to create required pages on first install/deploy?**

- **A blueprint is only a schema.** It defines fields, sections and options for a template — it does not create a page. A page exists only once there is a folder and content file under `data/storage/content/`.
- **Content is not in Git.** The repository ships blueprints, templates and snippets, but no content — it lives on the server and is excluded from Git. A fresh clone or first deployment therefore has the `home` and `blog` blueprints but none of the pages they describe.
- **The Panel depends on them.** The _Blog posts_ sidebar entry links to the blog page's Panel view and every post is created as its child — without the seeded blog page, there is no entry point for the posts workflow at all. The same goes for the **Projects**, **References**, **Offices** and **Products** sidebar entries: each links to its channel page's Panel view, whose lists resolve the seeded page as parent, so without those pages there is no entry point for the channel workflows at all (the entries simply do not appear).
- **Seeding is the content step the blueprint cannot do.** A handful of filesystem writes create the pages before the first Panel visit — no PHP, no DDEV, idempotent — the same approach as the [Kirby Baukasten](https://github.com/tobimori/kirby-baukasten) template, identical locally and over SSH on first deployment.
- **The file layout carries what the blueprint cannot.** `0_home/` sets the Home page's sort position, the bare `blog/`, `error/`, `projects/`, `references/`, `offices/` and `products/` folders create those pages as unlisted, the file names (`home.txt`/`blog.txt`/…) select the template, and the literal UUIDs keep references stable. Without the error page, Kirby answers 404s with a plain-text exception message instead of the site layout.

### Fresh install test

Clean install from the public repository in a throwaway folder. Run it from a scratch directory such as `~/my-web-projects`, **not** from inside this repository:

```bash
DIR="kirby6-fresh-$(date +%Y%m%d-%H%M%S)" && \
mkdir "$DIR" && cd "$DIR" && \
git clone --depth 1 https://github.com/mandrasch/kirby-v6-ddev-demo.git . && \
cp .env.local.example .env && \
mkdir -p data/storage/content/0_home && printf 'Title: Home\n\n----\n\nUuid: home\n' > data/storage/content/0_home/home.txt && \
mkdir -p data/storage/content/blog && printf 'Title: Blog\n\n----\n\nUuid: blog\n' > data/storage/content/blog/blog.txt && \
mkdir -p data/storage/content/error && printf 'Title: Page not found\n\n----\n\nUuid: error\n\n----\n\nText: The requested page could not be found.\n' > data/storage/content/error/error.txt && \
mkdir -p data/storage/content/projects && printf 'Title: Projects\n\n----\n\nUuid: projects\n' > data/storage/content/projects/projects.txt && \
mkdir -p data/storage/content/references && printf 'Title: References\n\n----\n\nUuid: references\n' > data/storage/content/references/references.txt && \
mkdir -p data/storage/content/offices && printf 'Title: Offices\n\n----\n\nUuid: offices\n' > data/storage/content/offices/offices.txt && \
mkdir -p data/storage/content/products && printf 'Title: Products\n\n----\n\nUuid: products\n' > data/storage/content/products/products.txt && \
ddev start -y && \
ddev composer install && \
ddev npm install && \
ddev npm run build && \
echo 'Nice, ready to launch!' && \
ddev launch /panel
```

No name override and no `.env` URL edit are needed: the project takes the timestamped folder's name, and the site URL comes from `DDEV_PRIMARY_URL` inside the container.

Cleanup once you are done — run this **inside the test folder**, since `ddev delete` acts on the project in the current directory:

```bash
ddev delete -Oy
```

That removes the containers and unregisters the project from the DDEV project list. The folder itself stays on disk; delete it manually if you want.

### Content is not in Git

The project follows the "content lives on the server" workflow:

- Content is stored in `data/storage/content/` and ignored by Git.
- Accounts (`data/storage/accounts/`), runtime files (`data/runtime/`), the license and generated media (`public/media/`) are ignored as well.
- Code is deployed with Git; content is **never** overwritten by a deployment.
- Production owns its content. Back it up regularly (snapshots, rsync, backup plugin).
- For local development, copy the production content down instead of pushing local content up.

This is a common Kirby workflow when editors work in the Panel. Guides and examples:

- [fortrabbit: Deploy Kirby with Git and rsync](https://docs.fortrabbit.com/guides/kirby/git-and-rsync) — Git for code, rsync for content.
- [DeployHQ: Deploying a Kirby CMS project](https://www.deployhq.com/guides/kirby) — shared, persistent `content`, `media` and accounts directories.
- [Contentsync plugin](https://github.com/zephir/kirby-contentsync) — `kirby content:sync` pulls content from the server to local.
- [kirby-deploy](https://github.com/arnoson/kirby-deploy) — deploy code and pull content.
- [Kirby Cookbook: Git-based FTP deploys](https://getkirby.com/docs/cookbook/development-deployment/git-based-ftp-deployment).

### Reset the repo

To reset a local environment to the state of a fresh clone (no pages, no posts, no Panel users, no caches, no dependencies, no `.env`), remove everything that Git does not track:

```bash
# preview everything that would be removed (dry run, deletes nothing)
git clean -ndx

# actually reset: all untracked and ignored files and directories
git clean -fdx
```

`git clean` never touches tracked files — the reset only deletes what the repository does not manage:

- `data/storage/content/` — pages, site settings, drafts and uploaded files (in this Composerkit layout there is no classic `content/` folder)
- `data/storage/accounts/` — Panel user accounts
- `data/storage/backups/` — backup archives
- `data/runtime/` — caches, logs, sessions
- `public/media/` — generated thumbnails and media versions
- `public/dist/`, `vendor/`, `node_modules/`, the Composer-installed plugins in `site/plugins/` — built assets and installed dependencies
- `.env` and a leftover `.dev` Vite marker
- the generated parts of `.ddev/` (docker-compose files, mutagen data — `ddev start` recreates them; the tracked `config.yaml` stays)
- `data/storage/.license` and plugin licenses — **the Kirby license key is deleted too and must be re-entered in the Panel**

Bring the project back up as after a fresh clone:

```bash
cp .env.local.example .env
ddev composer install
ddev npm install
ddev npm run build
```

Then re-run the commands from [Create the required pages](#2-create-the-required-pages); Kirby asks you to create a new admin on the next Panel visit.

This reset is destructive and not recoverable — content is never versioned (see above), so pull the production content down first if you need it. On the server, never run `git clean -fdx`: `data/` holds persistent production content there (see [Deployment](#deployment)).

### Frontend: Vite + Tailwind CSS within DDEV

The frontend is built with Vite 8 and Tailwind CSS 4 using [arnoson/kirby-vite](https://github.com/arnoson/kirby-vite).

On a fresh checkout, run `ddev npm install` and `ddev npm run build` once before opening the site.

Vite runs inside the DDEV web container and is exposed through DDEV's router:

```bash
ddev npm run dev
```

- Kirby site: `https://<folder-name>.ddev.site`
- Vite dev server: `https://<folder-name>.ddev.site:5173`

While the dev server runs, `vite-plugin-kirby` writes a `.dev` file in the project root (`VITE_SERVER=…`). The `vite()` helper uses its presence to choose between the dev server and the built assets. The file is generated, gitignored and excluded from deploys. If it is left behind after a crash, the site still points at port 5173 and renders unstyled when Vite is not running — delete `.dev` or run `ddev npm run build`. See the [plugin docs](https://github.com/arnoson/kirby-vite) for details.

#### Production build

```bash
ddev npm run build
```

This writes the manifest and hashed assets to `public/dist/`. The Vite/Kirby helper generates `site/config/vite.config.php`. Both are ignored by Git. The templates load the bundled assets with:

```php
<?= vite()->js('index.js', ['defer' => true]) ?>
<?= vite()->css('index.js') ?>
```

### Caching

TODO: This is not staticache yet

Kirby's cache is switched by a single environment variable (`site/config/config.php`):

```php
'cache' => [
    'pages' => [
        'active' => $isProduction,
    ],
],
```

- `KIRBY_ENVIRONMENT=production` enables the pages cache; the default is `production` (a server that forgets the variable gets caching — the safe direction). The local `.env` ships with `KIRBY_ENVIRONMENT=local`.
- Kirby flushes the pages cache automatically whenever content changes in the Panel, and it skips non-GET requests on its own.
- To test the cache locally, set `KIRBY_ENVIRONMENT=production` (and `KIRBY_DEBUG=false`) in your `.env`, reload a page and look into `data/runtime/cache/<host>/pages/`.
- Deployments sync `data/runtime/cache` on purpose (see `.rsync-exclude`): `rsync --delete` clears stale cache files on every deploy.
- Once Staticache ships Kirby 6 support (see TODO), it replaces this file-based fallback.

## Plugins

| Plugin                                       | What it adds                                                                 | Notes                                                                                                                                                                                         |
| -------------------------------------------- | ---------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `arnoson/kirby-vite` — Vite                  | `vite()` helper, dev server, manifest assets                                 | Composer; see [Frontend](#frontend-vite--tailwind-css)                                                                                                                                        |
| `tobimori/kirby-seo` — SEO                   | Meta, Open Graph, JSON-LD, SEO tab on `home`, `default`, `blog`, `blog-post` | Paid for public servers; license in `data/storage/.tm-licenses` (ignored); canonical base from the site URL (`DDEV_PRIMARY_URL` in DDEV, `APP_URL` on servers); currently pinned to `^3.0@rc` |
| `distantnative/retour-for-kirby` — Redirects | Retour area: redirect rules + 404 log                                        | `site/config/retour.yml` is server-owned (ignored, excluded from deploys)                                                                                                                     |
| `sylvainjule/backups` — Backups              | Backups area: create, download, delete ZIPs                                  | Archives in `data/storage/backups/` (excluded from deploys); temp downloads in `public/assets/backups-temp/`                                                                                  |
| `bnomei/kirby-janitor` — Janitor             | Backup engine and `janitor` field type                                       | Required by Backups; `getkirby/cli` is a direct (non-dev) dependency of this project for that reason                                                                                          |
| `mandrasch/panel-views` — Panel views        | Two views of the site blueprint: Pages (`/panel/pages`, pages list without a tab bar) and Site (`/panel/site`, opened on an Overview placeholder; tab bar with Overview / Settings / Metadata & SEO) | Local plugin (not Composer); picks the tabs of each view by name — keep the tab names in sync with `site.yml` and check both views after CMS updates; see `site/plugins/panel-views/index.php`                        |

## Deployment

DISABLED — the GitHub Actions workflow currently runs only manually (no push trigger) until it is verified against a real server.

The workflow in `.github/workflows/deploy.yml` installs Composer and npm dependencies, builds the assets and deploys via rsync.

`.rsync-exclude` protects server-owned data.

On the server, `data/` must be a persistent directory. With zero-downtime/release deploys, add `data/` (and `public/media/`) as shared directories. Never run `rsync --delete` or `git clean -fdx` over `data/` without excluding it.

The server's `.env` is never deployed (it is excluded like your local one) — create it yourself on the first deployment:

```bash
cp .env.production.example .env
```

Then set `APP_URL` in that file to your domain (`KIRBY_DEBUG=false` and `KIRBY_ENVIRONMENT=production` ship in the template). `IS_DDEV_PROJECT` is never set outside a DDEV container, so the server reliably takes the `APP_URL` branch in `site/config/config.php`.

## How was this created

```bash
mkdir kirby-v6-ddev
cd kirby-v6-ddev/
ddev config --php-version=8.4 --omit-containers=db --webserver-type=apache-fpm
ddev start
ddev composer create-project getkirby/composerkit .
ddev composer require arnoson/kirby-vite vlucas/phpdotenv
ddev composer require getkirby/cli
ddev composer require tobimori/kirby-seo:^3.0@rc distantnative/retour-for-kirby \
  sylvainjule/backups bnomei/kirby-janitor gearsdigital/periscope-for-kirby \
  johannschopplich/kirbylog
...
```

(The log viewer plugins were later removed again — see TODO. `getkirby/cli` moved from `--dev` to the regular dependencies because the Backups feature needs it on the server.)

Then the Blog blueprints, blocks and the Vite/Tailwind setup were added.

## AI assistance

This project was created via OpenCode Go / Desktop with DeepSeek v4 Flash and GLM-5.3.

## License

Composerkit: MIT License © Kirby Team.
Kirby CMS: [Kirby License](https://getkirby.com/license) © Bastian Allgeier.

For production pages, a Kirby license is required.
