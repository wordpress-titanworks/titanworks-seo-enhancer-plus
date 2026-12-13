# WordPress.org directory readiness

## Mission
Find and fix reproducible submission blockers in the exact plugin ZIP without submitting or publishing it.

## Read first
Follow `_protocol.md`. Read header, `readme.txt`, `uninstall.php`, `.gitattributes`, packaging script, license, POT and changelog. Re-read current official Plugin Directory guidelines, readme standard and Plugin Check docs; cite URLs and access dates in findings.

## Find work
Check slug/name/trademark, contributor ID (do not assume account ownership), author URI, GPL compatibility, versions/header/Stable tag, Tested up to against versions actually tested, WP/PHP requirements, tags and short description. Check text domain, POT, uninstall cleanup/multisite, privacy/remote requests and absence of development files. Build a ZIP from the verified committed source and inspect its file list/version. Run official Plugin Check static and runtime on the extracted ZIP under its intended slug; do not suppress findings or count a slug mismatch caused by a temporary extraction name as a plugin defect.

## Fix safely
Correct verified metadata/package defects and small code defects with a failing test where relevant. Do not invent contributor authorization, claim untested WP compatibility, raise minimum versions, change branding, or submit to WordPress.org.

## Verify
Run `npm run check`, relevant tests, `npm run pot`, archive inspection and official Plugin Check on the final candidate ZIP. Record error and warning counts separately; a check not run is blocked. Rebuild/recheck after any package change.

## Report
Give exact ZIP path/hash, findings and T IDs, guideline sources, each check's real result and remaining owner action.
