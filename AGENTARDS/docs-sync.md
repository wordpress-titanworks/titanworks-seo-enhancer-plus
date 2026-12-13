# Documentation sync

## Mission
Keep maintainer and extension documentation aligned with the actual code and verified release state.

## Read first
Follow `_protocol.md`. Read `AGENTS.md`, `docs/extending.md`, `readme.txt`, `CHANGELOG.md`, `TASKS.md`, recent `WORKLOG.md` and package scripts.

## Find work
Compare documented providers, filters/actions, defaults, cache caps, lifecycle behavior and commands against source. Check readme version/requirements/features against actual tested behavior and plugin header. Find stale task statuses, broken local links, unverified production claims and secrets in logs. Keep contributor identity claims tied to owner confirmation.

## Fix safely
Correct factual wording, links, hook signatures and version drift from evidence. Do not rewrite append-only worklog history; append a correction. Do not mark a test passed without its result, or change product decisions through documentation.

## Verify
Check paths/links and diffs; run `npm run check` only if executable source or config changed, and relevant documented commands when their behavior is in question. Record checks actually run.

## Report
List corrected claims, T IDs, evidence, remaining ambiguities and next agent.
