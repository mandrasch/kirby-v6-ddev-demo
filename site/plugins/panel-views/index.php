<?php

use Kirby\Cms\Page;
use Kirby\Panel\Controller\View\PageViewController;
use Kirby\Panel\Controller\View\SiteViewController;

/**
 * Limits a site view to the blueprint tabs named in `tabNames()`: they
 * form the tab bar in that order, and the view opens on the first of
 * them. Everything else (content, saving, permissions, title,
 * breadcrumb) stays with Kirby's site controller.
 */
abstract class FilteredTabsSiteViewController extends SiteViewController
{
	/** @return array<string> Blueprint tab names this view shows, in order */
	abstract protected function tabNames(): array;

	public function tab(): array|null
	{
		$blueprint = $this->model->blueprint();
		$tab       = $blueprint->tab($this->request->get('tab'));

		// a missing or foreign ?tab= opens the view's first tab
		if ($tab === null || in_array($tab->name(), $this->tabNames(), true) === false) {
			$tab = $blueprint->tab($this->tabNames()[0]);
		}

		return $tab?->toViewProps($this->fields());
	}

	public function tabs(): array
	{
		$byName = array_column(parent::tabs(), null, 'name');
		$tabs   = [];

		foreach ($this->tabNames() as $name) {
			if (isset($byName[$name]) === true) {
				$tabs[] = $byName[$name];
			}
		}

		return $tabs;
	}
}

/** `/panel/pages`: the pages list, with the tab bar hidden (single tab) */
class SitePagesViewController extends FilteredTabsSiteViewController
{
	protected function tabNames(): array
	{
		return ['pages'];
	}

	/** the view crumb behind the area crumb: "Site > Pages" */
	public function breadcrumb(): array
	{
		return [['label' => 'Pages', 'link' => '/pages']];
	}

	/**
	 * The header is titled "Pages" instead of the site title and is not
	 * editable: the site title is changed in the Site view
	 */
	public function props(): array
	{
		$permissions = $this->model->guards()->availability();
		$permissions['changeTitle'] = false;

		return [...parent::props(), 'permissions' => $permissions];
	}

	public function title(): string
	{
		return 'Pages';
	}
}

/** `/panel/site`: opens on Overview; Settings and Metadata & SEO follow */
class SiteSettingsViewController extends FilteredTabsSiteViewController
{
	protected function tabNames(): array
	{
		return ['overview', 'settings', 'seo'];
	}
}

/**
 * Page views: a top-level page that has no sidebar entry of its own
 * reads "Site > Pages > <Page>" (the "Pages" sidebar entry highlights
 * on it too, see `panel.menu` in `site/config/config.php`). Channel
 * pages keep "Site > Projects": they have a `panel.menu` entry linking
 * to their view.
 */
class SitePageViewController extends PageViewController
{
	public function breadcrumb(): array
	{
		$breadcrumb = parent::breadcrumb();
		$page       = $this->model;

		if (
			$page->parents()->isEmpty() === true &&
			$this->hasMenuEntry($page) === false
		) {
			array_unshift($breadcrumb, ['label' => 'Pages', 'link' => '/pages']);
		}

		return $breadcrumb;
	}

	protected function hasMenuEntry(Page $page): bool
	{
		foreach (kirby()->option('panel.menu', []) as $entry) {
			if (
				is_array($entry) === true &&
				($entry['link'] ?? null) === 'pages/' . $page->id()
			) {
				return true;
			}
		}

		return false;
	}
}

/**
 * Two views of the same site model and blueprint
 * (`site/blueprints/site.yml`): **Pages** at `/panel/pages` and **Site**
 * at `/panel/site`. The tab names above MUST match the tab names in
 * `site.yml` — a renamed tab drops out of its view without an error.
 *
 * Maintenance note: the `tabs()`, `tab()`, `title()`, `props()` and
 * `breadcrumb()` overrides belong to Kirby's `@unstable` Panel PHP
 * layer. Check both site views and a page view after every
 * `composer update getkirby/cms`.
 */
\Kirby::plugin('mandrasch/panel-views', [
	'areas' => [
		'site' => fn () => [
			'views' => [
				'site'       => [
					'pattern' => 'site',
					'action'  => SiteSettingsViewController::class
				],
				'site.pages' => [
					'pattern' => 'pages',
					'action'  => SitePagesViewController::class
				],
				// replaces the core page view to add the "Pages" crumb
				'page'       => [
					'pattern' => 'pages/(:any)',
					'action'  => SitePageViewController::class
				]
			]
		]
	]
]);
