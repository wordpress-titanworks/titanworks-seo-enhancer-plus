# Sitemap integrity

## Mission
Keep Google News XML valid, bounded and faithful to the 48-hour published-news dataset.

## Read first
Follow `_protocol.md`. Read provider contracts/registry, `News_Query`, `News_Sitemap_Provider`, `Xml_Renderer`, `Router`, `Index_Integration`, relevant XSD fixtures and `docs/extending.md`.

## Find work
Exercise published/draft/scheduled/deleted/password posts, public versus private post types, category exclusions, explicit index/noindex and the 48-hour boundary. Check the 1,000-candidate bound, publication dates, language/title escaping, canonical URLs, XML namespaces/XSD, fallback query var, unknown-slug 404, robots line and sitemap index entry. Review provider slug validation and generic SEO rewrite collisions. Distinguish an empty valid sitemap from a missing provider.

## Fix safely
Add a failing PHPUnit or E2E case for a concrete mismatch, then fix at the query/provider/renderer boundary. New datasets must be providers; never hard-code `news` in generic router, cache, index or schema code.

## Verify
Run `npm run check`, sitemap PHPUnit/XSD cases and Playwright sitemap/lifecycle cases. If provider or SEO routing changes, run the relevant compatibility combinations and inspect returned XML, not just HTTP status.

## Report
Include the post state/time boundary, XML or response evidence, T IDs, checks and any blocked integration state. Suggest cache-freshness or seo-compatibility when implicated.
