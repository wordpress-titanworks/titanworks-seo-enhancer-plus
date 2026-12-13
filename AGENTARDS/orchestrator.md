# Maintenance orchestrator

## Mission
Choose and run due plugin maintenance prompts sequentially, then give one evidence-based report.

## Read first
Follow `_protocol.md`. Read `AGENTARDS/README.md`, `TASKS.md`, recent `WORKLOG.md`, Git status and changes since the last maintenance run.

## Find work
Prioritize a reproducible P1/security or broken release gate, then open T rows, then the agent whose files changed most recently. For full-sweep mode run: test-gardener, security, sitemap-integrity, seo-compatibility, cache-freshness, custodian, accessibility, i18n, dependencies, directory-readiness, docs-sync. Skip irrelevant agents with a recorded reason; docs-sync runs last.

## Fix safely
Run one selected prompt at a time in this session. Keep each agent's scope and stop conditions. Never claim an agent ran if only its file was read. Do not run overlapping agents concurrently without explicit owner request and isolated worktrees.

## Verify
Confirm each executed agent recorded real checks and updated T rows/worklog. Summarize matrix coverage and blocked gates without converting old evidence into a current pass.

## Report
Give fixes, findings left open (T IDs), exact checks, blocked work and the next due agent. No publish, push, submission or production access from this prompt.
