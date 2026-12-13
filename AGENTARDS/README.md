# Plugin maintenance agents

Copy one line into a fresh coding-agent session. Each prompt reads `AGENTS.md` and [`_protocol.md`](_protocol.md), finds evidence-backed work, fixes safe items, verifies them, and records results in `TASKS.md` and `WORKLOG.md`. These are maintenance prompts, not release or production-deployment authorization.

```text
Read AGENTARDS/custodian.md and run it.
Read AGENTARDS/security.md and run it.
Read AGENTARDS/sitemap-integrity.md and run it.
Read AGENTARDS/seo-compatibility.md and run it.
Read AGENTARDS/cache-freshness.md and run it.
Read AGENTARDS/accessibility.md and run it.
Read AGENTARDS/i18n.md and run it.
Read AGENTARDS/test-gardener.md and run it.
Read AGENTARDS/dependencies.md and run it.
Read AGENTARDS/directory-readiness.md and run it.
Read AGENTARDS/docs-sync.md and run it.
```

For a focused sweep, copy `Read AGENTARDS/orchestrator.md and run it.` For a complete sweep, copy `Read AGENTARDS/orchestrator.md and run it in full-sweep mode.`

| Agent | Main trigger | Owns |
| --- | --- | --- |
| [custodian](custodian.md) | Weekly, before release | Unused code, naming and packaging hygiene |
| [security](security.md) | PHP/admin changes, before release | Input/output, permissions, secrets |
| [sitemap-integrity](sitemap-integrity.md) | Provider, query or XML changes | Google News XML and dataset correctness |
| [seo-compatibility](seo-compatibility.md) | SEO integration or WP update | Rank Math, Yoast, noindex, schema and index |
| [cache-freshness](cache-freshness.md) | Cache/query changes | 48-hour window, TTL, invalidation and cache plugins |
| [accessibility](accessibility.md) | Admin UI changes | Settings and editor meta box accessibility |
| [i18n](i18n.md) | String changes | Text domain, POT, locale behavior |
| [test-gardener](test-gardener.md) | After behavior or fixture changes | PHPUnit and Playwright coverage/reliability |
| [dependencies](dependencies.md) | Monthly, platform release or advisory | Composer/npm dev tooling and WP/PHP matrix |
| [directory-readiness](directory-readiness.md) | Before submission/release | Headers, readme, licensing, ZIP and Plugin Check |
| [docs-sync](docs-sync.md) | End of code-changing sessions | Hook docs, guides, task/changelog accuracy |
| [orchestrator](orchestrator.md) | Maintenance sweep | Selects and sequences these prompts |

Run sequentially by default. If explicitly asked to parallelize, use separate Git worktrees and avoid overlapping files or status edits; merge results afterward. Never let a maintenance agent deploy, submit to WordPress.org, publish a release, or change server settings. The owner must explicitly request those actions in the task outside these prompts.
