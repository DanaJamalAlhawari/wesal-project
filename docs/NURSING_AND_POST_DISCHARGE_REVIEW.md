# Nursing and post-discharge workflow revision

## User requirements

- Nurses see the patients they follow and record hospital vital signs.
- Hospital meals need an eaten/not-eaten checklist.
- Latest user decision supersedes the earlier external-medication idea: the doctor now writes hospital medication names, doses and times in WISAL. The nurse checks administration; WISAL does not claim integration with a hospital prescribing system.
- Doctors use WISAL for post-discharge medications, clinic visits, imaging, laboratory requests and specifically requested home vital monitoring.
- Family/patient measurement entry is available only against an active doctor monitoring request, not by default for every patient.

## Implemented independent part

New tables: `follow_up_requests`, `follow_up_readings`, created by additive migration 000009. Hospital `vital_signs` and `medication_records` were not repurposed as family data.

Doctor routes: GET/POST `/api/clinical/follow-up-requests`; PATCH `/{id}/close`; GET `/{id}/readings`.

Patient routes: GET `/api/portal/follow-up-requests`; GET/POST `/{id}/readings`.

Family routes: GET `/api/family/follow-up-requests`; GET/POST `/{id}/readings`.

Types: medication, clinic, lab, imaging, monitoring. Dosage is required for medication; a scheduled future date for clinic; vital type, unit and frequency for monitoring. Frequency and instructions are authored by the doctor; no clinical thresholds or schedules are invented. Clinic/lab/imaging entries are follow-up requests here, not external hospital bookings. Existing appointment APIs are separate.

The assigned doctor may prepare requests during admission or after discharge. The patient and linked family see them after discharge. Closed requests remain visible for history but accept no new readings. Measurements require a monitoring request, valid patient access, discharge, active request and allowed dates. Blood pressure requires two values; other types use one. Units come from the request. The author is recorded as either family member or patient user. The current assigned doctor can view the history and author names.

The temporary Blade tester has a doctor follow-up form and patient/family request lists, with measurement forms only for active monitoring requests. Lists refresh on login or using their Refresh buttons; there is no push delivery. Recorded readings are available to the doctor through the request's readings button/API.

## Approved nursing model and implementation

Multiple nurses may care for one patient. Admin records/imports nurses' shifts by department; there is no manual patient-to-nurse assignment. Access requires an active nurse account, active shift with `starts_at <= now < ends_at`, active department, and an admitted patient in a room of that department. Off-shift, revoked shifts, other departments and discharged admissions are denied. Legacy clinician/task/measurement read paths were updated to use shift access too.

`nurse_shifts` is the roster. Admin can add, deactivate, list or import shifts. Import accepts CSV/XLSX using the exact four-column template: `nurse_email,department_id,starts_at,ends_at`. The whole import rolls back if any row fails. Exact active duplicates are reused; overlapping shifts for the same nurse are rejected. Multiple nurses can share the same department/time. XLSX supports the standard 1900 date system, shared/inline strings and numeric dates in `xl/worksheets/sheet1.xml`. Formulas/oversized or malformed XML are rejected; this is a fixed template importer, not an arbitrary hospital workbook mapper. XLS/ODS are unsupported. Maximum file size 2 MB, 1000 rows. Date-times with offsets are normalized to server time; naive text/numeric Excel dates use server timezone (currently UTC).

`hospital_medication_doses` stores each explicitly scheduled dose authored by the patient's current doctor. The nurse can mark a due pending dose as given or not_given (reason required). Early, repeated, cancelled or off-shift checks are rejected. Doctor can cancel pending doses. Exact non-cancelled duplicate orders at the same time are rejected. There is no automatic medical schedule generation. Free-entry legacy medication recording is now restricted to Admin for compatibility/import, not the new nurse flow.

`hospital_meals` records breakfast/lunch/dinner eaten/not_eaten for the current day, once per admission/day/meal, with nurse attribution. Duplicate checks are rejected rather than overwriting another nurse's action. The first version has no correction/undo UI.

`hospital_activities` is the persistent patient care history. Dose checks, meal checks and hospital vital measurements write an activity and in-app notifications in the same transaction. `family_notifications` links each event to currently valid family identities. The patient receives an existing user notification. Family can mark only their own notifications read. Family members joining later can see the patient's past history; they do not get retroactive notification rows. No SMS/email is sent.

The temporary Blade page includes roster upload/manual forms for Admin, hospital dose entry for Doctor, a nurse patient list/details/checklists/vitals form, and hospital history/notifications for Patient/Family. Refresh buttons reload current data; there is no WebSocket push. The new components are in `resources/views/partials/nursing-tester*.blade.php`.

## Verification

- Six new isolated SQLite tests cover doctor request to family, family reading to doctor, unrelated doctor rejection, missing/closed request rejection, BP/future-date validation, pre-discharge hiding and own-patient entry.
- Full Laravel suite: 51 tests, 233 assertions passed, including seven nursing/import scenarios and six follow-up cases.
- Live Postman/Newman journey: 108 requests, 221 assertions passed, including shift-based access, doctor dose, nurse check, duplicate denial, meal and shared-code family notifications/history.
- Additive migrations 000009–000011 were applied locally; no original migrations or clinical records were reset. The pending checklist migration was corrected for a MySQL index-name length limit and resumed after confirming all four newly created tables were empty; no table was dropped.
- Blade JavaScript passes `node --check`; browser clicking for the new follow-up forms has not been performed.

## API additions

Admin: GET/POST `/api/nurse-shifts`; POST `/import`; GET `/template`; PATCH `/{nurseShift}/deactivate`.

Nurse: GET `/api/nursing/patients`; GET `/api/nursing/admissions/{admission}`; POST `/api/nursing/admissions/{admission}/meals`; PATCH `/api/nursing/doses/{dose}/check`; existing POST `/api/vital-signs` now uses current shift authorization.

Doctor: POST `/api/clinical/hospital-doses`; GET `/api/clinical/admissions/{admission}/hospital-doses`; PATCH `/api/clinical/hospital-doses/{dose}/cancel`.

Patient: GET `/api/portal/hospital-history`. Family: GET `/api/family/hospital-history`, GET `/api/family/notifications`, PATCH `/api/family/notifications/{familyNotification}/read`.

## Ready-to-try synthetic example

The existing demo patient profile 34 is admitted as admission 35 in synthetic department 13. Doctor: `doctor.care.1798302923@wisal.test`. Nurse: `nurse.care.1798302923@wisal.test`. Both use the fake demo password `CareDemo@123`. The nurse's demo shift ends `2026-12-27T00:35:24Z`; add a new shift after that time. A synthetic due dose (ID 2) remains pending for manual testing. Patient credentials and shared family code remain the ones previously supplied to the user; the code was not rotated. Do not use demo orders as medical instructions.

## Limits

These tests cover the documented functional paths, not clinical validation, production load or full concurrency stress. The checklist transactions lock the affected records/admission to prevent repeated checks and conflicting discharge writes, but simultaneous rota edits were not stress-tested. AI is deferred. XLSX imports must follow the documented template. All current UI lists are paginated/limited prototypes, not complete production dashboards.

## Type-specific post-discharge form

The temporary doctor form changes fields on request-type selection and clears/disables irrelevant values. Location is removed from the form and no longer accepted for new requests. Existing historical locations are not deleted.

- Medication: drug name (title), dose, frequency, optional doctor-authored treatment duration and instructions.
- Clinic: clinic/specialty name (title), required date/time and instructions.
- Lab: test name (title), optional preparation and instructions.
- Imaging: image/test name (title), required body part, optional preparation and instructions.
- Monitoring: title, vital type, unit, frequency, required start/end dates and instructions. The UI shows inclusive duration in days. Only monitoring accepts starts_on/ends_on and offers reading buttons/forms. Reading entry is hidden before the start or after the end; the server independently enforces the period and patient authorization.

Migration 000015 adds nullable medication_duration, body_site and preparation, leaving historical requests and original migrations intact. Other type-specific fields are excluded by API validation when irrelevant. Monitoring start dates cannot precede today, end cannot precede start, and clinic appointment dates cannot precede today; no new restriction on clock hour was added. Existing requests without dates remain readable.

Validation: 69 tests, 453 assertions passed. Added coverage for all five types, irrelevant-field exclusion, removal of new location input, monitoring periods, required appointment/image details, family-visible saved details and blocked readings outside the period. The rendered page returns HTTP 200 and both scripts pass node --check. A JavaScript field-state check exercises all five form variants, stale-value clearing, required flags and inclusive monitoring duration. Browser clicking was not automated.

Clinic scheduling update: only clinic requests accept scheduled_at. Lab and imaging do not show appointment fields, and the API excludes submitted scheduling values for those types. Doctor-written lab/image requests contain the test name, instructions/preparation and (for imaging) body part. Clinic dates are required, valid and today or later; earlier hours today remain allowed. Date fields show Arabic errors and clinic input has a today-at-midnight minimum. Latest validation: 71 tests, 491 assertions passed; rendered HTTP 200 and script syntax checks passed.

## Editing saved post-discharge requests

GET /api/clinical/follow-up-requests/{id} loads an assigned doctor's request and readings_count. PUT to the same route validates and updates the full type-specific payload inside a transaction; the admission is immutable. Patient/family list APIs read the same saved row, so Refresh displays the updated details without creating duplicate requests. The temporary editor has Edit Request, Save Changes and Cancel controls and locks the patient selector during editing. Doctor and patient/family lists have previous/next navigation.

Closed requests can be corrected while remaining closed; updates cannot change status or original author. Changing type clears irrelevant fields, and lab/image requests never gain appointment dates. Existing readings are retained. Once readings exist, request type, vital type and unit cannot change, preventing old measurements from acquiring a different meaning. Instructions, frequency and period remain editable. An unchanged historical clinic timestamp or monitoring start date is accepted when correcting text; new past dates are rejected.

Validation: 75 tests, 576 assertions passed. Edit tests cover all five types, visibility from patient and family accounts, role/patient restrictions, rollback on invalid dates, historical dates, type changes and preserving readings/closed status. Both rendered scripts pass node --check and /backend-test returns HTTP 200. A JavaScript function check loads/cancels all five editor types and verifies field values and historical-date handling; browser clicking was not automated.

## Shift-based meal checks and compact nursing cards

Meal permissions use the fixed hospital time blocks in Asia/Amman, in addition to the nurse having a currently active department assignment: A 07:00–15:00 accepts breakfast and lunch; B 15:00–23:00 accepts dinner; C 23:00–07:00 accepts no main meals. End boundaries are exclusive. These are the approved shift meal permissions, not separate breakfast/lunch clock windows. No shift schema or schedule import format was changed.

GET /api/nursing/admissions/{id} includes meal_context with code, label, hours, allowed_meals, meal_date and timezone. Both meal statuses (eaten/not_eaten) are rejected with a meal validation error outside the permitted block. The server recomputes permissions inside the transaction, so stale UI does not bypass the rule. A meal remains unique per admission/date/type across nurses. Meal dates and the displayed daily list use the hospital calendar date, including across UTC midnight. Existing recorded meals remain visible and locked. Rejected checks generate no meal, activity or notification.

The nursing checklist uses compact medication/meal cards with a status badge and clear checkbox action. Medication cards retain name, amount, scheduled date/time and recording status/author; internal dose IDs and prescription instructions are omitted from the checklist. The full stored order and audit data remain intact. Patient information is a short readable summary rather than raw JSON. Nonpermitted meals show a disabled checkbox and explanation; already recorded meals remain checked/locked as appropriate.

Verification: 87 Laravel tests, 704 assertions passed. Added coverage includes morning two-meal acceptance, evening/night rejection, duplicate prevention, exact 07:00/15:00/23:00 boundaries, hospital-date rollover and expired access. JavaScript function checks cover all ABC checkbox states, recorded meals and removed medication detail text. /backend-test and /doctor return HTTP 200 and their rendered scripts pass node --check. No real meal or medication check was submitted during UI verification.
