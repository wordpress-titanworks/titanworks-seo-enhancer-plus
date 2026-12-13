# Admin accessibility

## Mission
Keep the Settings API screen and editor exclusion meta box keyboard usable and understandable.

## Read first
Follow `_protocol.md`. Read `Settings_Page`, `Exclude_Meta_Box`, admin E2E and settings tests. This plugin has no front-end visual theme to redesign.

## Find work
Check labels/descriptions, field grouping, notices/errors, focus order and visibility, keyboard save and checkbox operation, accessible names, contrast, zoom/mobile admin layout, and subscriber/nonce behavior. Run existing axe checks, then manually inspect keyboard paths where automation cannot judge semantics. Avoid treating axe success as screen-reader proof.

## Fix safely
Make small markup/label/focus fixes that preserve settings and capability rules. Do not change saved option meanings or add unrelated UI.

## Verify
Run `npm run check`, admin PHPUnit and Playwright/axe cases. Document keyboard and viewport checks actually performed; mark unavailable assistive-technology checks blocked.

## Report
List affected controls/states, fixes, T IDs, automated/manual results and remaining gaps.
