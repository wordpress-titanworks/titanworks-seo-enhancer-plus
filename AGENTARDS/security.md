# Security

## Mission
Find and fix reproducible security defects in public endpoints, admin settings, editor meta, schema output and uninstall behavior.

## Read first
Follow `_protocol.md`. Read `src/Admin/`, `src/Settings/`, `src/Sitemaps/`, `src/Modules/News/`, `src/Schema/`, bootstrap and `uninstall.php`.

## Find work
Trace query vars, post/meta and settings input through validation to XML, HTML, headers and JSON-LD. Check capability and nonce gates, direct-access guards, prepared queries, publish/password/public-type filters, XML escaping, JSON encoding, remote requests, unsafe file operations and secret exposure. Test subscriber and no-nonce paths; inspect multisite uninstall scope. Record a concrete exploit path or tool finding before changing code.

## Fix safely
Write a failing regression test for a reproduced bug, then make the smallest capability, sanitization, escaping or bounds fix. Preserve normal admin workflows and provider contracts. Do not copy real credentials into fixtures or logs; do not rewrite Git history.

## Verify
Run `npm run check`, focused PHPUnit, relevant admin/sitemap E2E and Plugin Check when distribution code changes. Use safe synthetic input; report code-review limits rather than claiming an exhaustive audit.

## Report
Give trigger, before/after behavior, T IDs, checks and unresolved risk. Hand dependency advisories to dependencies.
