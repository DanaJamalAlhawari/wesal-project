# WISAL Backend — Database Migration Plan

## Status

Seven additive migrations have been applied. Existing base migrations were not edited. The database check confirmed 60 vital-sign rows remain and all 60 have a vital-type link; `respiratory_rate` remains available as a non-primary type. The caregiver invitation migration added one invitation permission per patient and expiring, one-use invitations. `migrate:status` confirms all migrations are applied. PHP syntax and route registration were checked; the application test suite has not yet been run.

Confirmed decisions:

- Separate `caregiver` role.
- Five vital types: blood pressure, blood glucose, temperature, oxygen saturation, and heart rate.
- Clinical alerts are separate records from notifications.
- One editable discharge plan per admission, without plan-version history.
- No staff-department pivot in the initial backend.
- Manual CareMate assignment first; AI suggestions and caregiver availability later.
- Use per-record attribution fields and timestamps; no generic audit-log table in the initial design.
- `patients` is the source of truth for medical demographics; `users` is the login/account profile.
- Only the first caregiver link can carry `can_invite_members`; later invited caregivers receive no invitation permission. Admin can always invite.
- The active local database is MariaDB 10.11 with the MySQL driver, and the current migrations are applied. It contains 60 vital-sign rows across six existing types, including `respiratory_rate`; preserve them all.

## Migration principles

1. Add new migrations; do not rewrite migrations that may already have run.
2. Preserve existing records and use a staged backfill if a new foreign key replaces a text code.
3. Keep the current `restrictOnDelete` approach for clinical history.
4. Do not introduce medical thresholds. Units and allowed value formats are validated; clinical ranges need approved clinical rules.
5. Keep schema changes separate from API/controller changes so each step can be explained and checked.

## Migration A — Add caregiver role

Alter the `users.role` allowed values to:

`admin`, `doctor`, `nurse`, `patient`, `family`, `caregiver`.

No new roles/permissions tables are needed for this fixed role set. Laravel validation and role middleware/policies must use the same allowed role list. Caregiver-specific patient access still comes from `patient_caregivers`; the role alone grants no patient access.

## Migration B — Add the vital type catalog

Create `vital_types`:

| Field | Definition |
|---|---|
| `id` | Primary key |
| `code` | Required string, unique; stable machine code |
| `label_en` | Required string |
| `label_ar` | Required string |
| `default_unit` | Nullable string; a convenience default, not a substitute for the reading's unit |
| `supports_secondary_value` | Boolean, default false |
| `is_primary` | Boolean, default false; identifies the five user-selected primary types |
| `is_active` | Boolean, default true |
| `created_at`, `updated_at` | Timestamps |

Seed these six initial rows:

| Code | Meaning | Default unit | Secondary value | Primary |
|---|---|---|---|---|
| `blood_pressure` | Blood pressure; `vital_signs.value` = systolic and `secondary_value` = diastolic | `mmHg` | Yes | Yes |
| `blood_glucose` | Blood glucose | Not preselected; unit stays explicit per reading until project unit is chosen | No | Yes |
| `temperature` | Body temperature | Not preselected; unit stays explicit per reading until project unit is chosen | No | Yes |
| `oxygen_saturation` | Oxygen saturation | `%` | No | Yes |
| `heart_rate` | Heart rate / pulse | `bpm` | No | Yes |
| `respiratory_rate` | Existing additional measurement; preserve existing historical records | `breaths/min` | No | No |

Heart rate is a separate record, even when the same device reports it with a blood-pressure reading. `respiratory_rate` is retained as an additional non-primary type because the current database already has records for it.

### Link vital readings to their type

The current `vital_signs` table has a required string `vital_type`. Use a staged, data-safe transition:

1. Add nullable `vital_type_id` FK to `vital_types` with restricted delete.
2. Insert the six catalog rows (five primary plus existing `respiratory_rate`).
3. Backfill the six observed existing type codes to `vital_type_id`. Before applying, confirm there are no additional distinct codes; do not guess mappings for unknown strings.
4. Update model validation and reads/writes to use the catalog relation. Keep the existing required `unit` per measurement. For BP, require both values; for the other four types, require `secondary_value` to be null.
5. After all 60 existing rows (and any new rows) have been mapped and confirmed, make `vital_type_id` required and remove the legacy string field in a later migration. Do not delete or rewrite vital readings.

Add an index suitable for querying a patient's admission/type/time. Existing index on (`admission_id`, `vital_type`, `measured_at`) will need to be replaced with (`admission_id`, `vital_type_id`, `measured_at`) when the legacy string column is retired.

## Migration C — Add clinical alert records

Create `clinical_alerts` with these fields:

| Field | Definition |
|---|---|
| `id` | Primary key |
| `patient_id` | Required FK to `patients`, restricted delete |
| `admission_id` | Nullable FK to `admissions`, restricted delete; supports non-admission/home monitoring alerts |
| `vital_sign_id` | Nullable FK to `vital_signs`, restricted delete; link when triggered by a measurement |
| `alert_code` | Required stable string identifying the alert rule/type |
| `title` | Required short text |
| `description` | Nullable details |
| `severity` | `low`, `medium`, `high`, or `urgent` |
| `status` | `open`, `acknowledged`, `resolved`, or `cancelled` |
| `triggered_at` | Required date/time |
| `acknowledged_by`, `acknowledged_at` | Nullable user FK and date/time |
| `resolved_by`, `resolved_at` | Nullable user FK and date/time |
| `resolution_notes` | Nullable text |
| `created_at`, `updated_at` | Timestamps |

Add nullable `notifications.clinical_alert_id` FK to `clinical_alerts`, restricted delete. This lets one clinical alert generate separate notifications for multiple authorized recipients. Keep existing `notifications.type` and `read_at` for delivery/read behavior.

Add indexes for (`patient_id`, `status`, `triggered_at`) and (`admission_id`, `status`, `triggered_at`). Validate that `admission_id` belongs to `patient_id` and `vital_sign_id` belongs to that same patient/admission. Exact clinical triggers are a later workflow decision and must not be inferred from arbitrary thresholds.

## Migration D — Track the last discharge-plan editor

Keep the existing unique `discharge_plans.admission_id` rule, so one plan exists per admission. Add nullable `updated_by` FK to `users` with restricted delete.

When an approved plan is changed, the API must set status back to `pending_approval` and clear `approved_by` and `approved_at`. The plan is editable; prior content is not versioned in the initial design.

## Existing tables with no planned schema change

- `patient_caregivers`: keep unique patient/caregiver pair, access level, active flag, and validity dates. Update API validation to allow `family` or `caregiver` users.
- `care_groups` / `care_group_members` / `home_care_tasks`: keep the current group-scoped member FK. Implement task status transitions in the API; no availability or AI-suggestion table yet.
- `patients` and `users`: keep existing fields for now; use the patient record as medical-demographic source of truth and account fields as user profile/login data. Do not delete duplicate columns in this phase.
- `discharge_plans`: do not add a revisions table.
- No `staff_departments`, `caregiver_availability`, `ai_task_suggestions`, or generic audit table in the initial schema.

## Application changes required alongside these migrations

These are code changes, not database migrations:

- Role validation and authorization must recognize `caregiver`; caregiver access is still patient-link and access-level scoped.
- Patient-caregiver and care-group membership endpoints must accept approved `family` and `caregiver` accounts.
- Add a `VitalType` model and relationship; validate type code, unit, BP two-value semantics, and allowed values before saving observations.
- Add a `ClinicalAlert` model and relationships; keep notification recipient/read behavior independent.
- Discharge-plan updates after approval must require re-approval and set `updated_by`.
- Ensure every linked admission/task/instruction/measurement belongs to the same patient context.

## Execution order after design review

1. Active driver is confirmed as MySQL/MariaDB; confirm the distinct vital type list immediately before migration because it can change. Do not expose `.env` secrets.
2. Add the role and type-catalog migrations.
3. The staged vital-sign FK/backfill migration is applied. The legacy `vital_signs.vital_type` string remains for a safe application transition.
4. Clinical alerts and the optional notification link are applied.
5. Discharge-plan `updated_by` is applied.
6. `VitalType` and `ClinicalAlert` models and their core relationships are added. `VitalSign`, `Notification`, `DischargePlan`, `User`, `Patient`, and `Admission` relationships are updated.
7. User validation and caregiver-link/group/task assignment logic accept the `caregiver` role.
8. API workflows now exist for role-scoped care tasks, clinical instructions, medication records, vital signs/type catalog, manual clinical alerts, caregiver invitations, and editable/re-approvable discharge plans.
9. Remaining backend work includes caregiver/patient-facing data access, automatic notifications and clinical trigger rules, CareMate caregiver task endpoints, and an AI service/provider decision. No clinical thresholds or AI model/provider were invented.

The landing page routes and assets are outside this plan and should remain untouched.
