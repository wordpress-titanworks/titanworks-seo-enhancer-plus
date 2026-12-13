# Cache freshness and query cost

## Mission
Keep the 48-hour news window fresh under XML transients and page caches while bounding query work.

## Read first
Follow `_protocol.md`. Read `Page_Cache`, `Cache`, `Router`, `News_Query`, `Seo_Index_Cache`, relevant hooks in `docs/extending.md`, and cache tests.

## Find work
Measure `Cache-Control`, `Expires`, `X-LiteSpeed-Cache-Control`, LiteSpeed documented actions, absent-LiteSpeed behavior, WP Rocket exclusions and WP Super Cache handling. Check rendered XML transient TTL and filters cannot exceed 300 seconds; check invalidation on publish, update, unpublish, delete, relevant meta/term/settings and SEO option changes. Compare cached index/robots behavior after activation and deactivation. Inspect actual query limits and repeated request cost; do not guess performance gains.

## Fix safely
Write a failing regression for stale output or excessive TTL first. Fix the smallest invalidation or header path, preserve provider-driven URL purges, and keep documented third-party hook names exact. Do not alter server or cache-plugin settings.

## Verify
Run `npm run check`, cache PHPUnit and Playwright sitemap/compatibility cases. Record observed headers, transient expiry and cache-plugin versions. Label an unavailable plugin test blocked.

## Report
Give before/after TTL and invalidation evidence, T IDs, checks and any unresolved cache layer.
