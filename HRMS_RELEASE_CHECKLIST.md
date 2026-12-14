# HRMS release checklist

17 October 2026. **NO-GO for production today.** Checked local items are evidence only; unchecked approval/operational items block launch. No release candidate tag or deployment was created.

## Completed local verification

- [x] Actual reports/code/roles/integration boundaries inspected; scope and conflict reports prepared.
- [x] Strategy and initial matrix prepared before baseline execution.
- [x] Safe SQLite baseline327/1742 and final328/1784 passed; no failed/error/skipped final cases.
- [x] New B integration regression covers source facts, independent approval, retry safety, private PDF and analytics.
- [x] Existing A1/C1/D/E/domain security and reliability tests passed within bounded contracts.
- [x] Pint and production Vite build passed.
- [x] Read-only routes/schedules/migration inventory; lifecycle pending explicitly recorded.
- [x] Original29 reports and pre-existing300 source/config/test/lock files preserved.
- [x] UAT, defects, deployment/rollback and smoke packages prepared.

## Blocking scope, acceptance and artifact gates

- [ ] HR sponsor accepts bounded release scope or separately completes lifecycle A2/C2/F (GAP-01).
- [ ] Named HR/finance/recruiter/manager/employee UAT executed, evidence and sign-offs recorded (UAT-01).
- [ ] All included high defects resolved or explicitly accepted by authorized owner; no unexplained financial discrepancy.
- [ ] Exact reviewed source revision, artifact/lockfile/assets hashes and rollback revision approved (REL-01).
- [ ] Required dependencies audited again and full tests/build/platform/cache checks pass on that immutable artifact.
- [ ] Country/currency/proration/overtime/approval/retention/visibility policies accepted; no legal defaults inferred.
- [ ] Final launch window, responders, go/no-go authority and communication approvals recorded.

## Blocking platform and recovery gates

- [ ] Supported web/CLI/worker runtime/extension/DB versions verified in staging.
- [ ] MySQL migration manifest reviewed, including pending lifecycle decision; fresh/upgrade/concurrency/restart rehearsal passes (DB-01).
- [ ] Production HTTPS, debug=false, least-privilege DB, cookies/proxies/session/cache/private-storage/key custody verified.
- [ ] Supervised queues and scheduler demonstrate fresh completed runs, locks, retries and failure alerts (OPS-01).
- [ ] Provider configured and specifically authorized test confirms acceptance/delivery/bounce semantics; or disabled email explicitly accepted in release scope.
- [ ] Backup completeness/encryption/key recovery and isolated restore demonstrated; measured RPO/RTO accepted.
- [ ] Realistic load/monitoring thresholds and on-call escalation approved.
- [ ] Compatible rollback or forward-recovery path rehearsed with newer writes and external side effects accounted for.
- [ ] Post-deployment smoke accounts/data and operator procedure approved.

## Decision record

Release ID/hash: not assigned. Scope approval: pending. HR/finance UAT: pending. Operations/DBA/security: pending. Sponsor production authorization: pending. Decision: **Hold**.

The remaining-work roadmap gives dependencies and closure evidence. No checkbox may be closed merely because a report exists or a schedule is registered.
