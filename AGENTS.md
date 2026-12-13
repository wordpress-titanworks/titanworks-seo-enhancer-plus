# AGENTS.md — TitanWorks SEO Enhancer Plus

WordPress.org-bound plugin. Slug/text domain `titanworks-seo-enhancer-plus`, namespace `TitanWorks\SeoEnhancerPlus`, prefix `twsep_` / `TWSEP_`. Requires WP 6.7+, PHP 8.1+.

## Layout
- `titanworks-seo-enhancer-plus.php` — header, constants, autoloader, lifecycle hooks, `plugins_loaded` boot.
- `src/` — classes (`Class_Name` → `src/Path/Class_Name.php`). Every file starts with an `ABSPATH` guard.
  - `Contracts/` provider interfaces; `Registry/` provider registry; `Sitemaps/` router, renderer, cache, index/robots integration; `Schema/` JSON-LD output modes; `Modules/News/` the shipped dataset; `Compat/` SEO plugin detection; `Settings/` + `Admin/` Settings API.
- `uninstall.php` — removes `twsep_*` options and transients (multisite aware).
- `docs/extending.md` — provider contract and hook reference. Keep it in sync with `apply_filters`/`do_action` calls.

## Rules
- Add datasets as providers; never special-case a dataset in `Router`, `Cache`, `Index_Integration` or `Schema_Output`.
- Never flush rewrite rules on a normal request. Set the `twsep_flush_rewrite` flag (consumed by `Lifecycle::maybe_flush()` on `admin_init`).
- Escape late (`esc_xml`, `esc_html`, `esc_attr`, `wp_json_encode`). No remote requests, no telemetry.
- Never print a second JSON-LD graph when Rank Math or Yoast is active.

## Commands
```
composer install && npm install
npm run check          # php -l, PHPCS (WordPress + PHPCompatibilityWP), PHPStan L6
npm run env:start      # wp-env: dev http://localhost:8898, tests http://localhost:8899 (admin/password)
npm run test:php       # PHPUnit in tests-cli
npm run test:e2e       # Playwright against :8898
npm run plugin-check   # WordPress Plugin Check (static + runtime)
npm run pot            # regenerate languages/*.pot
npm run package        # releases/<slug>-<version>.zip via git archive
```
E2E uninstall test uses `wp plugin uninstall --skip-delete`: the plugin dir is a bind mount of this repo — never run a plain `wp plugin delete/uninstall` inside wp-env.

Track work in `TASKS.md`, log sessions in `WORKLOG.md`.
Reusable, plugin-specific maintenance prompts are in `AGENTARDS/README.md`; they are excluded from release ZIPs.
