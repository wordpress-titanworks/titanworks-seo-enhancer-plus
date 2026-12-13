# SEO compatibility

## Mission
Keep Rank Math, Yoast and standalone behavior correct without duplicate schema graphs or stale sitemap-index entries.

## Read first
Follow `_protocol.md`. Read `Seo_Plugin_Detector`, `Seo_Index_Cache`, `Index_Integration`, `Schema_Output`, news schema provider, lifecycle/settings hooks, and compatibility tests.

## Find work
Test plugin off/on and deactivation/reactivation, site privacy, global/post-type noindex, explicit per-post index precedence, index-cache refresh on lifecycle/update/settings changes, robots/index entries, and standalone/Rank Math/Yoast JSON-LD modes. Confirm guarded calls when third-party classes are absent. Compare third-party APIs with installed source or current official docs before changing hooks. Pin a compatible SEO plugin release when testing minimum WordPress if the current release raises its WP requirement.

## Fix safely
Reproduce the exact combination first, add a failing test, and change only the relevant compatibility layer. Preserve third-party settings; do not flush rewrites on routine requests or print a second graph when an SEO plugin owns schema.

## Verify
Run `npm run check`, focused PHPUnit and Playwright compatibility/lifecycle cases with and without Rank Math/Yoast. Include LiteSpeed on/off when index or cache behavior changes. Name plugin and WP/PHP versions in results.

## Report
List each tested combination and real outcome, T IDs, unsupported upstream combinations and next agent.
