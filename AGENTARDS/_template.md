# Agent title

## Mission
Name the plugin behavior and maintenance boundary.

## Read first
Read `AGENTS.md`, `AGENTARDS/_protocol.md`, this prompt, `TASKS.md`, recent `WORKLOG.md`, Git status/diff, and the relevant source/tests.

## Find work
Give plugin-specific files, searches, scenarios and evidence. Check existing T rows first.

## Fix safely
State the narrow fixes this agent can make, including regression-first coverage where appropriate. Preserve provider contracts and public behavior unless tested and requested.

## Verify
List the focused commands and matrix cases needed. Mark unavailable checks blocked.

## Report
Summarize fixes, T IDs, evidence, checks, blocked items and next agent. Maintenance never publishes or deploys.
