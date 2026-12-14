# HRMS release and rollback plan

17 October 2026. **Prepared, not executed; production release not approved.** This supplements the original HRMS_PRODUCTION_DEPLOYMENT_CHECKLIST.md and HRMS_BACKUP_AND_RECOVERY.md without replacing them. Current checkout is a local candidate for review, not a tagged/approved release candidate.

## Ownership and release record

Assign named release manager (go/no-go and communications), engineering lead (artifact/schema compatibility), DBA (backup/restore/reconciliation), operations (deployment/workers/monitoring), security (secret/access controls), HR/finance (business reconciliation/acceptance). No names or approval references are supplied yet.

Release record must contain: scope/version, immutable source revision, lockfile/asset/artifact SHA-256, build/runtime versions, approved migration manifest, previous compatible artifact, backup/snapshot/key references (never secret values), UAT/defect approvals, window, rollback triggers, responders, communication destination and authorization. No tag/commit/push/deploy occurred here.

## Gates and artifact preparation

1. Resolve HRMS_RELEASE_CHECKLIST.md. Full lifecycle remains unavailable; obtain explicit reduced scope or complete separately. Confirm intended country/currency/proration/OT/approvers and source cut-offs.
2. Review all existing uncommitted/untracked work, including earlier phases. Freeze an approved revision only after review. Produce a clean immutable artifact using locked PHP/JS dependencies, built Vite assets and reviewed configuration. Do not ship .env, local databases, private uploads/logs, test evidence, credentials or dev tooling.
3. Run complete regression, dependency/platform audits and build against that artifact. Phase14 current suite328/1784 is local evidence; it does not certify a later artifact. Preserve test outputs/checksums.
4. Pin actual web/CLI/worker PHP/extensions and MySQL. Test config/route/view caches in isolated staging with production-like configuration; refresh caches from deployment secrets, never from developer .env.
5. Verify public-only web root, HTTPS/proxies, debug=false, dedicated DB identity, secure HttpOnly/SameSite cookies, shared sessions/cache/locks, private storage ACLs and approved logging/retention. Preserve application encryption key and authorized key recovery custody.

## Database and backup sequence

- Inventory exact pending migrations. Local lifecycle migration 2026_10_17_054749 is pending; later phase migrations are applied. A blind migrate command would include it. DBA must review/approve intended manifest and compatibility instead of treating pending as automatically safe.
- Rehearse fresh and upgrade paths on an authorized sanitized MySQL copy. Validate constraints and employee/status/attendance/leave-ledger/payroll-generation/policy-acknowledgement counts and totals, private-file hashes and encrypted-field readability before/after.
- Prefer additive compatible stages: expand schema, deploy compatible code, migrate/backfill in controlled resumable steps, validate, then remove obsolete structures in a later separately approved release. No destructive contraction in the same cutover without an independently rehearsed recovery plan.
- Capture a consistent encrypted DB+private-file backup, release/config versions and recoverable key reference. Approve RPO/RTO and retention. Test restore to isolated storage/database with mail/workers disabled; record measured recovery and reconciliation.
- Database changes and post-release writes may make down migrations unsafe. Never use migrate:fresh, broad rollback or an old snapshot on business data without explicit recovery approval and a plan for newer writes.

## Authorized deployment sequence (instructions only)

1. Confirm approval/window/responders and exact hashes. Announce through the approved channel only after separate communication authorization.
2. Inspect queue/outbox/native payroll operations. Stop new producer dispatch and quiesce or drain workers safely before schema-sensitive steps; account for in-flight jobs and provider outcomes. Preserve checkpoints; do not clear queues to make health green.
3. Capture fresh consistent backup/recovery point, confirm restore access and write-control boundary. Put application into agreed maintenance/read-only mode if required by rehearsed schema plan.
4. Deploy the approved artifact atomically; apply only the reviewed migration sequence with operator approval. Check database compatibility before traffic switch.
5. Refresh production config/route/view caches from the correct environment and verify built assets manifest. Do not regenerate the application key.
6. Gracefully restart supervised workers on the new code. Cover attendance, leave, payroll, recruitment, performance, documents and default queues. Validate retry_after/timeout/backoff and shared lock behavior; avoid queue starvation.
7. Enable the agreed scheduler (one effective scheduler or a proven shared-lock design). Registered schedules: attendance/payroll/recruitment/performance every five minutes; leave/documents hourly. Observe actual completed source runs, not only cron existence.
8. Perform HRMS_POST_DEPLOYMENT_SMOKE_TESTS.md with authorized test identities. Reconcile critical source totals; obtain HR/finance confirmation before enabling high-impact processing.
9. Monitor continuously during cutover and first hour, review after 24 hours and after the first scheduled cycle for every included workflow. Proposed durations require owner approval; payroll acceptance must include its first authorized processing cycle. Hand over only when operational and business owners record acceptance.

No worker/scheduler start, migration, transport send or deployment step above was executed in this phase.

## Rollback triggers and decision

Immediate stop/escalation: sensitive data visible to wrong role, unexplained payroll/ledger discrepancy, missing private evidence, unauthorized account access/change, corrupt schema or unrecoverable job duplication. Also stop for agreed availability/error/latency/queue-age thresholds or failed critical smoke; numeric thresholds and RPO/RTO must be agreed before release, not invented during an incident.

Release manager decides go/hold/rollback with engineering/DBA and HR/finance. Preserve logs/request IDs/checkpoints and exact artifact/schema versions. Freeze new financial/notification work while uncertain outcomes are reconciled. Do not repeatedly replay failed jobs or resend uncertain mail.

## Rollback options

A. **Code-only rollback:** allowed only if the previous artifact is tested compatible with the current schema/data/job payloads. Stop producers/quiesce workers, switch artifact, rebuild environment caches, restart compatible workers, run smoke/reconcile. Keep additive migrations if backward compatible; do not blindly reverse them.

B. **Forward fix:** when new writes/schema cannot safely be reversed, keep controlled maintenance, prepare a narrowly reviewed correction and regression test, then validate before resuming. This requires incident authorization; it is not preapproved by this runbook.

C. **Consistent restore:** use only after DBA/business approval accepts data-loss boundary and has captured newer writes/side effects for reconciliation. Restore DB and corresponding private files/key compatibility into isolated recovery first; validate counts/totals/hashes/decryption, then perform approved cutover. Resolve newer leave/payroll/acknowledgement facts from durable evidence. Never overwrite without an agreed reconciliation plan.

External side effects are not undone by code or DB rollback: emails already accepted/delivered, employee communications, exported documents and bank payments require independent reconciliation. This app has no automated bank reversal. Candidate uncertain deliveries must be checked with the provider before retry. Account/session access and stale queue payloads must be re-evaluated after recovery.

## Recovery evidence and communications

Record trigger/time, decision/approver, last good point, newer-write handling, chosen option, executed commands/artifact hashes, row/amount/file reconciliation, measured RPO/RTO, provider/queue disposition and smoke results. Release manager communicates status/impact/recovery only to approved recipients; no messages are sent by this audit. Post-incident review updates the runbook after explicit review. Rollback readiness remains **designed but unverified** until the drill succeeds.
