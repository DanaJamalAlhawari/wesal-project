# WISAL API verification

Date: 2026-12-26. Target: local Laravel HTTP API at `127.0.0.1:8000/api`.
Runner: Newman 6.2.3 with the importable Postman v2.1 collection.

Latest result after the edge-case review: **96 HTTP requests, 196 assertions, zero failures**. Duration approximately 17.2 seconds. Raw JUnit results: `latest-results.xml`.

## Verified scenarios

- Admin login, creation of fake doctor/nurse/patient/caregiver accounts, role login, logout and token rejection after logout.
- Department/room creation, patient profile, admission, duplicate-admission rejection, blocked discharge without approved plan, and bed release on discharge.
- Doctor/nurse patient lists, denial of access to unrelated patients and Admin-only routes.
- Instructions, assigned nursing task start/completion, duplicate completion rejection, blood-pressure format validation, recording synthetic measurements and medication administration.
- Manual clinical alert creation, acknowledgement and resolution.
- Caregiver basic/limited/full read restrictions, first-caregiver invitation, invitation acceptance, no inherited invitation rights, and one-use invitation rejection.
- Discharge draft/submission/approval, clearing approval after edit, blocked discharge before reapproval, successful discharge after reapproval.
- Admin creation of care groups/members/home tasks; denial of caregiver group management/distribution; assigned caregiver start/completion; revoked caregiver access and empty task list.
- Own notifications for all five roles, Admin dashboard/statistics/charts/reports/activities/operational alerts/staff workload/patient journey.
- API responses do not expose top-level exception/file/trace details.

## Fix and test corrections

The live run revealed debug exception details in API error responses. `bootstrap/app.php` now strips exception, file, line and trace data from API errors and returns a generic message for server errors. Validation errors and HTTP status codes remain available. A regression test verifies this with debug enabled.

The initial collection omitted required date parameters for the report endpoint; the request was corrected. An immediate rerun correctly hit the existing login rate limit. The final run took place after the limit window expired; rate limiting was not weakened.

Laravel test suite: **26 tests, 75 assertions passed**, including 24 targeted tests and two original example tests. The targeted tests use an isolated in-memory SQLite database. Detailed edge cases and fixes are listed in `../docs/BACKEND_EDGE_REVIEW.md`.

## Data and limits

Synthetic test records remain in the local database for inspection, including earlier runs. The latest successful run used patient profile 30, unrelated profile 31, admission 33, discharge plan 22 and home task 28. Existing data was not reset or deleted.

AI was deliberately deferred by the user. Clinical thresholds and automatic medical trigger rules are not configured. This is a sequential functional test of the listed scenarios, not exhaustive coverage of every validation branch, concurrency, performance, deployment or clinical correctness. Requests mainly assert status codes; additional checks cover approval reset, released bed, invitation rights, revocation and error details.

No frontend or landing-page files were edited for this verification. No migration changes were needed.
