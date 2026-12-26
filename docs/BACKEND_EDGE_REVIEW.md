# Backend edge-case review

## Scope and results

The user requested backend-only review, repairs, permission checks and report validation. AI remains deferred. No new migrations or external model calls were needed.

- Laravel: 26 tests, 75 assertions passed. Two tests are the original example tests; 24 exercise application behavior.
- Postman collection via Newman 6.2.3: 96 requests, 196 assertions passed. See `../postman/latest-results.xml`.
- SHA-256 comparison: all 43 captured landing views/assets, web routes and migration files unchanged from the start of this review.
- SQLite fixtures are in-memory and isolated. Newman runs against the local MariaDB-backed HTTP service with clearly synthetic records retained for inspection.

## Repairs

1. Profile/logout and invitation routes now use the same active-account, token and role checks as the other role routes. A suspended account's otherwise valid token cannot read profile.
2. Instruction read access follows the admission's current doctor. The former doctor loses access after reassignment. Editing still requires authorship plus current assignment (or Admin).
3. Medication recording rejects completed/cancelled instructions, future administration times and numbers too large for the existing decimal column.
4. Vital-sign writes reject future measurement times and values that exceed the database's numeric storage capacity. These are storage/time checks, not clinical thresholds.
5. Clinical-alert creation rejects an explicit patient ID that conflicts with the admission instead of silently replacing it.
6. Invitations for deleted patients return a controlled not-found response; revoke no longer passes a missing patient into a typed authorization method.
7. The assigned doctor can read medication history; other doctors cannot use this route to read unrelated admissions.
8. Hospital tasks cannot start/complete after discharge. Task start/complete/cancel and caregiver start/complete re-read and lock the task inside a database transaction, so a stale request cannot simply overwrite a newer terminal task state. Notifications for these transitions participate in the same transaction.

## Tested exceptional cases

- Suspended account with an existing token; mismatched token ability; unrelated patient and other user's notification.
- Doctor reassignment; cancelled medication instruction; future recorded time; decimal overflow; patient/admission mismatch.
- Caregiver attempts to manage groups or distribute tasks; basic/limited/full visibility; revoked/expired links.
- Expired invitation, deleted patient, reduced inviter access and attempted privilege escalation; no user creation on rejected acceptance.
- Duplicate admission, discharge without approval, approval invalidation after edit, duplicate completion, revoked task list and logout token rejection.
- Report required dates, reversed date interval, midnight/end-of-day inclusion, exclusion of next-day records, exact status counts and discharge events independent of admission date.

## Report interpretation

The report's admission totals describe admissions starting within the selected period. `discharge_events_in_period` separately includes patients admitted earlier and discharged within the period. Appointment/home-task totals use their scheduled dates. New user/patient counts exclude soft-deleted records, following the existing Eloquent model behavior. Counts were checked with deliberately known fixtures; no report calculation change was required.

## Remaining limits

This verifies the listed workflows and edge cases. It is not a production deployment audit, clinical validation, load test, or complete concurrency stress test. Row locks were added to task transitions, but a real parallel-request stress suite across all resources has not been run. AI and automatic clinical-threshold rules remain out of scope by agreement. In-app notifications work; email/SMS delivery is not configured.
