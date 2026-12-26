# WISAL Backend — Database Design Review (Draft)

This is the Phase 2 review of the current schema against the ten WISAL feature groups. The initial review was read-only; after the user's approval, the additive migrations described in `BACKEND_DATABASE_MIGRATION_PLAN.md` were applied. Existing migrations were not edited.

## User-confirmed decisions

These decisions were confirmed after the initial review and should guide the eventual migration plan:

1. Add a distinct **`caregiver`** account role, separate from `family`.
2. Track these five primary vital types: **blood pressure, blood glucose, temperature, oxygen saturation, and heart rate**.
3. Keep **clinical alerts** separate from ordinary user notifications.
4. Keep **one editable discharge plan per admission**, with no plan-version table in the initial design.

### Vital-sign representation agreed for the draft

Use stable type codes such as `blood_pressure`, `blood_glucose`, `temperature`, `oxygen_saturation`, and `heart_rate`. Blood pressure needs two values (systolic and diastolic); heart rate is a separate measurement even if a cuff reports it alongside blood pressure. The remaining three use one value. Store the unit with each measurement, and do not add clinical thresholds until they are approved. The selected type list currently does not include respiratory rate.

**Data-preservation finding:** the connected MariaDB 10.11 database (MySQL driver) has 60 vital-sign rows and six existing type codes: `blood_glucose`, `blood_pressure`, `heart_rate`, `oxygen_saturation`, `respiratory_rate`, and `temperature`. Keep `respiratory_rate` in the catalog as an additional, non-primary type so current records remain readable; the five selected types remain primary. The current migrations are all marked as run.

## 1. Current schema inventory

`users` uses one fixed `role` enum (`admin`, `doctor`, `nurse`, `patient`, `family`, `caregiver`) and status (`active`, `inactive`, `suspended`). It stores account identity/contact fields, preferred language, and a soft-delete timestamp.

| Table | Current fields / important constraints |
|---|---|
| `patients` | Optional unique `user_id`; unique medical-record number and optional unique national ID; first/last name, DOB, gender, blood type, phone/address, medical history, allergies, emergency contact; timestamps and soft deletes. Current `PatientController` validates common profile fields but does not accept `blood_type`, `medical_history`, or `allergies` on create/update. |
| `departments` | Unique name, optional description/location, active flag, timestamps. |
| `rooms` | Required department, room number/type/floor/capacity, available/occupied/maintenance status; unique room number within department. |
| `admissions` | Required patient, room, doctor, and admitted-by user; admission/discharge times, reason, diagnosis, admitted/discharged/cancelled status, notes; indexes by patient/status and room/status. |
| `patient_caregivers` | Patient, caregiver user, optional authorizing user, relationship, basic/limited/full access, optional validity interval, active flag; unique patient/caregiver pair. |
| `clinical_instructions` | Admission, doctor, title/description, priority, pending/in-progress/completed/cancelled status, issue/due times, patient/family visibility flags. |
| `care_tasks` | Admission, optional instruction, required assigned nurse and creator, optional completer, title/description, priority/status, scheduled/completed times and completion notes. |
| `medication_records` | Admission, optional care task, required clinical instruction and administering user, medication/dose/unit/route, scheduled/administered times, notes. |
| `vital_signs` | Admission, recorder, optional care task, string `vital_type`, primary value, optional secondary value, unit, measured time, review flag, notes; indexed by admission/type/time. |
| `discharge_plans` | One plan per admission (unique FK), creator, optional approver, discharge/home-care/follow-up instructions, draft/pending-approval/approved/cancelled status, approval and planned discharge times. |
| `appointments` | Patient, optional doctor/department/admission/discharge plan, type/title/description, scheduled time/duration, scheduled/completed/cancelled/missed status, notes; indexes by doctor/time and patient/time. |
| `care_groups` | Patient, optional discharge plan, creator, name/description, start/end dates, active flag. |
| `care_group_members` | Care group, user, member role, join time, active flag; unique group/user pair. A second composite unique key supports the home-task member constraint. |
| `home_care_tasks` | Care group, optional assigned member constrained to that same group, creator, optional completer, title/description, priority/status, scheduled/completed times, completion notes; indexed by group/status/time. |
| `ai_analyses` | Patient, optional admission, analysis type, optional model/version, JSON input/result, optional risk level/recommendations, pending/completed/failed status, optional reviewer/review data, analyzed time. |
| `notifications` | Recipient user, title/message, task/appointment/instruction/alert/reminder/general type, priority, optional FKs to several related records, read time; indexed by recipient/read time. |

Laravel support tables include `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens`, `sessions`, and `personal_access_tokens`.

## 2. Current relationship and delete behavior

- One user may have one patient profile; a patient may have many admissions, appointments, caregiver links, care groups, and AI analyses.
- One admission has a patient, room, doctor, admitting user, and related instructions, nursing tasks, medication records, vital signs, appointments, and at most one discharge plan.
- One patient and caregiver user can have one current link row. That row can be disabled, but the unique pair prevents keeping multiple historical authorization periods as separate rows.
- Care groups belong to a patient; group membership is a many-to-many relation between groups and users. A home-care task can only be assigned to a member of its own group (composite FK).
- Most clinical foreign keys use `restrictOnDelete`; users and patients also use soft deletes. This favors preserving clinical history. Normal workflows should cancel/deactivate records instead of hard deleting them.
- `home_care_tasks.assigned_member_id` is nullable but its validity is protected through a composite key with `care_group_id`.

## 3. Feature-to-schema coverage

| Feature | Existing tables | Design note |
|---|---|---|
| 1. Patient and admission | users, patients, admissions, departments, rooms, patient_caregivers | Core entities exist. No staff-to-department assignment relationship exists. Admission room is mandatory. |
| 2. Nursing care | care_tasks, medication_records, users, admissions | Schema fields exist, but no care-task or medication API workflow. Medication rows must remain separate from task rows. |
| 3. Vital signs | vital_signs, admissions, users | One string type and one/optional second value. Type/unit/value meaning must be centrally validated. No catalog table exists. |
| 4. Doctor orders/follow-up | clinical_instructions, appointments, users, admissions | Instruction table exists; appointments exist. No instruction API workflow. |
| 5. Notifications/alerts | notifications and related tables | General notifications exist. `type=alert` is not a full clinical-alert lifecycle (acknowledge, resolve, audit). |
| 6. Patient/family portal | users, patients, patient_caregivers, notifications | Data relationships exist; no patient/family API access group. |
| 7. Discharge planning | discharge_plans, admissions, appointments, clinical_instructions | One plan per admission and approval fields exist. No plan authoring API or revision history. |
| 8. CareMate | care_groups, care_group_members, home_care_tasks, discharge_plans, users | Manual groups and task assignment fit the schema; availability and AI assignment suggestion history are absent. |
| 9. AI insights | ai_analyses, vital_signs, care_tasks, admissions | Analysis storage exists; no API workflow. No separately persisted suggestions or weekly reports. |
| 10. Dashboards/reports | operational tables above | Most metrics can be derived; avoid storing duplicate counts. Current endpoints are Admin-only. |

## 4. Main design issues to resolve

### A. Duplicate patient demographics

`users` and `patients` both have names, DOB, gender, phone, and address. A patient profile can exist without a user account, which is useful, but linked records can disagree. Proposed rule: treat `patients` as the authoritative medical-record demographics and `users` as account/contact settings; when an account is linked, decide whether selected fields are synchronized or displayed from the patient record. Do not silently keep two competing values.

### B. Roles and caregiver identity

The role enum should now include `caregiver` in addition to `admin`, `doctor`, `nurse`, `patient`, and `family`. `patient_caregivers` and care-group membership can reference either family or caregiver users, subject to patient-specific access. Current validation expects the `family` role, so it will need to be updated when implementation begins. Fixed roles can still be enforced with role middleware/policies without extra role/permission tables.

The schema has no staff-department mapping. If each staff user belongs to one department, a nullable `department_id` on users can work. If staff can work in multiple departments, use a `staff_departments` pivot. Do not add either until the expected assignment rule is chosen.

### C. Vital types and medical values

The current string `vital_type` is flexible but permits inconsistent spelling/units unless every write path validates it. The `secondary_value` field can represent two-value measurements such as systolic/diastolic, but its meaning depends on the type.

**Decision:** use the five user-selected primary types and preserve the existing `respiratory_rate` as an additional non-primary catalog entry. A small `vital_types` catalog defines stable code, translated labels, default unit, whether a second value is used, and primary/active flags. Keep clinical thresholds out until approved by a qualified source. Blood pressure stores systolic and diastolic values; heart rate remains a separate vital type even when measured by the same device.

### D. Clinical alerts versus notifications

The current notifications table has `type=alert` and optional links to records, but no alert state, acknowledgement, resolution, or assigned reviewer. An alert is a clinical event; notifications are messages sent to users.

**Decision:** keep `notifications` for delivery/read state and add `clinical_alerts` for the clinical event. Link notifications to an alert so one alert can notify several authorized users. The initial alert design should include severity, lifecycle state, trigger time, acknowledgement/resolution actor and time, and a link to the relevant patient/measurement where applicable. Do not use thresholds that have not been approved.

### E. Discharge plan versions

The unique admission FK encodes exactly one plan per admission. Existing status and approval fields support a simple draft → pending approval → approved workflow, but edits overwrite the current plan and do not preserve prior versions.

**Decision:** keep the existing one-plan-per-admission unique relationship and allow that plan to be edited. After an approved plan is edited, return it to pending approval and clear/reset approval metadata until it is approved again. Do not add plan version history in the initial design. Consider `updated_by` so the latest editor is attributable.

### F. Links that can point to mismatched records

Some rows store both a direct patient/admission link and a link to another object that also belongs to a patient/admission. Examples: appointment patient + admission/discharge plan, AI analysis patient + admission, medication admission + instruction/task. Foreign keys only ensure that each referenced row exists; they do not ensure that all links belong to the same patient/admission. Validate those combinations in Laravel, or redesign to avoid redundant FKs where that makes sense.

### G. Caregiver availability and AI task suggestions

The current schema supports manual home-task assignment. It does not store availability or an auditable AI suggestion/accept/reject workflow.

**Proposal:** finish manual task assignment and completion first. Add availability and persisted task suggestions only when the expected scheduling rules and acceptance flow are clear. AI suggestions should be organizational; a human approves them before creating/reassigning a care task.

### H. Deletion and audit

The existing `restrictOnDelete` choices are a good default for clinical history. Keep hard deletion unavailable for records referenced by care history; deactivate accounts/links and cancel tasks/appointments/plans instead. Existing creator/recorder/approver fields provide some attribution, but edits to clinical records are not generally versioned. Decide whether a dedicated audit log is required for the project or whether per-record created/updated/reviewed fields are sufficient for the first release.

## 5. Proposed relationship rules

These are recommendations to confirm before migrations:

1. A patient profile may exist without a login; if linked, the `user_id` remains one-to-one and the patient record is authoritative for medical demographics.
2. A patient can have many admissions, but no more than one active admission at a time.
3. A room cannot exceed capacity; a room should not accept a new active admission while unavailable or full. `AdmissionController` currently locks the patient and room, blocks a second admitted admission, checks room availability/capacity, and updates room status in a transaction. Preserve these rules when expanding the API; the database itself does not encode all of them as constraints.
4. A caregiver link is scoped to a patient and valid only when active and within its validity interval. Only users with the approved caregiver role can be linked.
5. An instruction, task, medication, or measurement linked to an admission must belong to that admission's patient; validate this in Laravel.
6. Every discharge plan belongs to one admission; appointment and care-group links to a discharge plan must refer to that same patient. The appointment controller already includes patient/admission/discharge-plan consistency checks; confirm the same rule in any new endpoint.
7. A group member and any assigned home-care task must remain within the same care group (already enforced for home task assignment by a composite foreign key).
8. Preserve clinical history with restricted hard deletes; use status transitions/deactivation for normal operations.

## 6. Migration-impact proposal (not executed)

Likely no new tables are required just to complete all basic manual workflows. Candidate schema changes depend on the decisions above:

- **Confirmed caregiver role:** add `caregiver` to the allowed user-role values through a new migration; then update role validation and authorization in application code.
- **Confirmed vital types:** add a `vital_types` catalog with unique `code`, English/Arabic labels, `unit`, `supports_secondary_value`, `is_active`, and timestamps. Seed the five selected codes: `blood_pressure` (mmHg, secondary value enabled), `blood_glucose` (unit to be configured per reading/type decision), `temperature` (unit to be configured), `oxygen_saturation` (%), and `heart_rate` (bpm). No thresholds. Link `vital_signs` to the catalog (prefer a new nullable FK first, backfill existing codes, then make required and retire the string field only after existing data has been handled).
- **Confirmed clinical alerts:** add `clinical_alerts` with patient, optional admission, optional source vital-sign link, alert code/title/description, severity, status, trigger time, acknowledgement actor/time, resolution actor/time/notes, and timestamps. Add nullable `notifications.clinical_alert_id` so an alert can create notifications for multiple authorized users. Exact alert statuses and triggers must be defined before implementation.
- **Confirmed single discharge plan:** retain the existing unique `discharge_plans.admission_id`; no revision table. Add nullable `updated_by` if the team accepts the recommended last-editor attribution. On edits to an approved plan, reset it to `pending_approval` and clear approval fields.
- Do not add `staff_departments`, caregiver availability, AI task-suggestion storage, or a generic audit-log table in the initial schema unless the user chooses those features now.
- Keep patient/users demographic fields as-is for now and document which record is authoritative; no destructive removal or automatic synchronization is proposed.

These are design proposals based on the user's confirmed choices and the defaults listed in section 7; they are not implemented. Do not edit an existing migration in an environment where it may already have run; use a new migration for an approved change and confirm data/backward-compatibility needs first.

## 7. Remaining decisions before finalizing this draft

1. **Staff departments:** can one doctor/nurse work in multiple departments? Current schema has no staff-department relation.
2. **AI task coordination scope:** should the first release provide manual assignment and defer AI suggestions/availability, or persist AI suggestions and caregiver availability in the first backend release?
3. **Audit depth:** is creator/approver/updated-by attribution enough, or do you require a full history of edits to clinical records?

### Approved beginner-friendly defaults

- Treat `patients` as the medical record's source of truth for patient demographics; treat the linked `users` row as the login/account profile. Avoid attempting to synchronize both copies silently.
- Do not add a staff-department pivot yet. Keep current department links on rooms/admissions/appointments and add staff affiliation only if staff-directory filtering by department is required.
- Implement manual CareMate assignment and completion first; defer saved AI suggestions and caregiver availability until the task workflow is working and the scheduling rules are defined.
- Keep direct attribution fields (`created_by`, `recorded_by`, `completed_by`, `approved_by`, and where useful `updated_by`) plus timestamps; defer a generic full audit-log system for the initial beginner-friendly build.

The user approved these defaults. The four product decisions and three defaults are now settled for the initial design. This document does not authorize schema changes by itself.
