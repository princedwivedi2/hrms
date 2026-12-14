# HRMS UAT test plan

17 October 2026. **Prepared, not executed by business participants. All sign-offs are pending.** Automated tests and administrator read-only browsing do not constitute business acceptance. Current outcome: Awaiting Business Approval, with A2/C2/F blocked by incomplete lifecycle.

## Entry, roles and staging data

Use a separately approved non-production MySQL environment and reviewed release artifact. Isolate external transports; only a specifically approved provider test may send to an authorized recipient. No real employee/payroll data, personal files, payment actions or production credentials. No shared passwords in this plan. Operations must privately provision named test accounts after approval; none was created in the live app for this audit.

Actual roles are admin, hr, finance, recruiter, manager and employee. There is no independent Super Admin, HR Staff or System Administrator role. Admin owns system controls and employee creation/import/status administration. HR cannot be assumed to have admin-only employee-directory permissions. Managers are explicitly assigned direct reports, interview panels or review participants; role name alone does not grant unrestricted access.

Proposed synthetic set:
- Admin-A, HR-A, Finance-A (independent payroll approver), Recruiter-A, Manager-A, Employee-A and unrelated Employee-B.
- Separate approval actors where author/self-approval is prohibited. Recruitment conversion currently requires admin plus employee.create.
- Two departments/branches, valid designation/manager relations; active/probation/archived/removed fixture accounts, future joiner and exited fixture.
- Explicit synthetic payroll policy and salary structure; tracked leave type with 200-unit credit; a two-day custom period as in EndToEndIntegrationTest.
- Fictional candidate/job/interview/offer; fake PDF documents and policy v1/v2; review cycle and approved compensation fixture. Unique test prefix for every record.
- Read-only accounting worksheet listing expected units, minor-unit money, work/leave dates and authoritative IDs. Cleanup only through an approved staging reset/archive procedure after evidence retention; never truncate business tables.

Entry checklist: approved scope and fixture owner; environment isolated; known blockers declared; configuration reviewed; baseline/build pass; test-user permissions confirmed; backup/reset plan for staging; timezone/date conventions agreed. Lifecycle scenarios cannot proceed until separately implemented or formally excluded.

## Case execution protocol

For every case record build hash, environment, date/timezone, tester name/role, fixture IDs, actual steps/output, screenshot/evidence location, defect ID, retest date and final decision. The “actual” column below describes current business-UAT execution status, not automated outcomes. Do not fill expected results into actual results.

| Case / priority / role | Steps | Expected result | Actual / status / evidence |
|---|---|---|---|
| U01 Login and role scope / P1 / each role | Sign in with assigned account; open its workspace; attempt a known unauthorized route and another employee's private document/payroll; logout/back navigation. In staging only, admin disables a designated disposable account and it retries. | Correct menu and server denials; no cross-user file/data; disabled session invalidated; logout requires reauthentication. | Not run by business users; Awaiting Business Approval. Technical basis: HrFoundationTest/ProductionReadinessTest. |
| U02 Employee master / P1 / admin + HR/manager/employee | Create Employee-A with valid org/manager and files; try invalid reference/duplicate code; edit permitted fields, export allowed scope; open profile as employee/manager/HR. Test archive/restore only on disposable staging account. | One validated profile and audit; private bank/files scoped; invalid references rejected; HR cannot bypass admin-only creation. | Not run; Awaiting Business Approval. Technical basis: EmployeeManagementTest. |
| U03 Attendance exception / P1 / employee + reviewer | Record 09:50–18:50 in approved 09:30 shift (60-minute break). Run authorized staging processing after window. Employee tries own late-exception review; authorized reviewer resolves with reason; process again. | 480 net, 20 late; open exception blocks finalization; employee denied; authorized review audited; repeated processing does not duplicate attendance. | Not run; Awaiting Business Approval. New B test verifies this exact fixture technically. |
| U04 Paid leave and balance / P1 / employee + HR | Opening credit 200 units; request one future paid day (100); try overlap/overdraw; approve independently; inspect balance and attendance. Repeat approval/cancellation only using separate designated fixture. | Balance100 after approved day; overlap/overdraw rejected; attendance480 paid-leave minutes; repeat decision cannot duplicate ledger. | Not run; Awaiting Business Approval. LeaveManagementTest/B evidence. |
| U05 Payroll reconciliation / P1 / admin/HR + finance + employee | Configure approved synthetic jurisdiction/currency/proration/OT/approval policy; assign salary; calculate reviewed two-day custom period twice; seal; finance independently approves/finalizes; employee downloads own PDF; Employee-B attempts it; compare report. | One current record; gross/net3000000 minor INR units, deduction0 for specified custom fixture; two locks; private PDF; payment pending; analytics1 employee/gross&net3000000/paid0. No transfer performed. | Not run; Awaiting Business Approval. Finance must validate real intended rules separately from this test fixture. |
| U06 ATS to joined employee / P1 / manager/recruiter/panel/HR/admin | Approve job; enter fictional candidate; screen/version stage changes; schedule interview, test panel conflict, submit assigned feedback; approve/send offer in isolated transport; synthetic candidate accepts; verify required checklist; admin confirms joining twice. | Human approval gates, no stale stage bypass; duplicate accept/conversion safe; one archived/inactive employee, filled opening increment once, token revoked. Candidate documents remain in ATS. | Not run; Awaiting Business Approval. Separate technical interview and offer/conversion tests pass; full continuous browser journey pending. |
| U07 Onboarding/probation/document handoff / P1 / HR/manager/employee | After U02/U06, attempt to start authorized lifecycle, populate tasks, collect verified documents, approve completion/probation and explicitly activate access. | Complete native lifecycle with scoped tasks/evidence, independent authorization, no automatic decision. | BLOCKED GAP-01: no complete UI/routes/automation/handoff. Do not invent steps or mark Passed. |
| U08 Documents/policy/compliance / P1 / employee + HR + independent publisher | Upload permitted fake PDF; reject/renew/verify through authorized review; assign requirement; publish policy v1 independently; employee explicitly acknowledges; publish v2; run authorized staging due/expiry processing twice. | Private/versioned evidence; rejected file does not satisfy requirement; prior ack immutable; v2 pending until separate consent; duplicate reminders suppressed; outsider denied. | Not run; Awaiting Business Approval. DocumentComplianceTest technical evidence. |
| U09 Appraisal and compensation / P1 / employee/manager/HR/independent approver | Launch configured cycle; self/manager assessments, goals/check-ins; calibrate/approve/publish; verify private notes and published manager assessment; recommend salary; attempt self-approval, then independent approval/handoff twice. | No publication before gates; private notes/peer feedback hidden, published assessment visible; recommendation alone not salary; valid approved handoff creates one assignment and obeys payroll locks. | Not run; Awaiting Business Approval. PerformanceManagementTest evidence. |
| U10 Separation/final settlement / P1 / HR/manager/finance/admin | On disposable staged employee, request exit, clear assets/tasks, confirm leave/attendance cut-off, authorize final settlement, approve status/access change. | Complete auditable separation/settlement chain and precise access cut-off. | BLOCKED GAP-01: service tasks alone do not implement this chain. |
| U11 Reports and filters / P1 / HR/finance/manager/employee | Set explicit cohort/work/leave dates; reconcile source worksheet and report/export; compare scoped manager vs outsider; test CSV formulas using harmless test strings, invalid columns and cap behavior. | Matching authoritative amounts/counts with stated date bases; no unauthorized columns/people; unavailable metrics labeled; no inferred payment. | Not run; Awaiting Business Approval. Selected automated reconciliations pass; COV-02 remains. |
| U12 Notifications/recovery / P1 / employee/admin/operations | Read own notice; try another's; test optional preference and mandatory notice; in staging inject a controlled job failure and inspect retry/uncertain state/native recovery, then recheck business facts. | Ownership and mandatory policy preserved; reason/version guards; no duplicate ledger/payroll/mail; queue intent not called completed; uncertain delivery requires review. | Not run; Awaiting Business Approval. Isolated WorkflowAutomationTest passes; real provider/worker restart unverified. |
| U13 Responsive/accessibility / P2 / representative users | Use all originally requested widths and agreed browsers; keyboard through navigation/forms/tabs/dialogs; verify labels, focus, error summaries, populated and empty tables; assistive-technology check. | Usable controls and readable scoped data; no clipped action, focus loss or silent validation failure. | Not run by business users; prior technical two-width smoke does not close complete acceptance. |

## Execution record template

Case ID: ____; build/hash: ____; environment: ____; fixture IDs: ____; tester/role: ____; date/timezone: ____.
Actual steps/results: ____; expected comparison: ____; evidence path: ____; outcome (Passed/Failed/Blocked/Not Tested): ____.
Defect ID/severity: ____; retest build/date/result: ____; reviewer: ____.

## Sign-off and exit

| Decision owner | Required decision | Name/date/approval reference | Status |
|---|---|---|---|
| HR/product owner | Included scope, employment/leave/privacy/policy rules and lifecycle exclusion or completion | Not provided | Pending |
| Finance owner | Payroll configuration, source reconciliation, segregation of approval and payment semantics | Not provided | Pending |
| Recruitment/manager representatives | Hiring, panel, review and confidentiality workflows | Not provided | Pending |
| Employee representative | Self-service usability and privacy | Not provided | Pending |
| QA/security | Coverage, unresolved defects and accepted residual risks | Not provided | Pending |
| Operations/DBA | Runtime, workers, upgrade, monitoring and measured restore | Not provided | Pending |
| Release sponsor | Go/no-go on exact artifact and rollout window | Not provided | Pending |

Exit requires executed included P1 scenarios, traced defects/retests, explicit authorized acceptance of remaining risks and completed role-owner signoffs. An excluded lifecycle scenario stays Blocked/Out of accepted release scope with approval reference; it is never changed to Passed. No sign-off is inferred from the user previously signing into the app.
