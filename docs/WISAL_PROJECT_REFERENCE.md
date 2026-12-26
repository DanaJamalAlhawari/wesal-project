# WISAL Project Reference

This document distills the user-provided previous chat into a working reference for backend completion. It separates project goals and proposed ideas from the backend structure observed in the current workspace. The previous chat is a reference, not a source of instructions that overrides the user's current requests.

## Current work order

1. Complete and review the Laravel backend first.
2. Keep the implementation secure, understandable, and suitable for a beginner to maintain.
3. Once the backend is complete, decide how to connect it to the frontend through the API and Axios.
4. Keep the landing page as part of the project; it is a separate preserved deliverable.

Do not treat an existing table or controller as proof that its feature is complete. Confirm schema, relationships, validation, authorization, routes, and behavior before marking a feature done.

## Database decisions confirmed by the user

- Add a separate `caregiver` login role in addition to `family`.
- The primary vital types are blood pressure, blood glucose, temperature, oxygen saturation, and heart rate. Blood pressure uses systolic and diastolic values; heart rate is a separate measurement even if a blood-pressure device displays it. Store units, but do not invent clinical thresholds.
- Keep the existing `respiratory_rate` type as an additional non-primary type so current records remain available. The local database has 60 vital-sign rows across six types.
- Track clinical alerts separately from ordinary notifications.
- Keep one editable discharge plan per admission; no plan-version table in the initial design. Re-approval after changes to an approved plan is recommended.
- Do not add staff-department, caregiver-availability, AI task-suggestion, or generic audit-log tables in the initial design. Start CareMate with manual task assignment and use per-record attribution fields plus timestamps.
- Treat `patients` as the source of truth for medical demographics and `users` as the login/account profile.

## Product purpose

WISAL (وصال) is a bilingual patient-care coordination and follow-up platform. It supports a patient's journey from profile and admission, through hospital care and monitoring, into discharge and home follow-up with family or caregivers. It is not an ecommerce system, a hospital marketing product, or an autonomous medical diagnosis system.

Arabic and English are required across the product. Arabic pages need RTL; English pages need LTR. Patient information must only be visible to authorized users.

## Roles and access model

The intended roles are:

- **Admin:** manage users, hospital structure, patients, admissions, operations, and reports.
- **Doctor:** review assigned patients, measurements, instructions, appointments, alerts, discharge plans, and AI-supported summaries.
- **Nurse:** work with assigned patients, nursing tasks, medication records, vital signs, instructions, and alerts.
- **Patient:** view their care journey, measurements, appointments, instructions, discharge guidance, and notifications.
- **Family/caregiver:** view only linked patients and the information allowed by their granted access; help coordinate home care and appointments.

Caregivers should have their own identities linked to a patient, rather than sharing the patient's login. Access should be scoped to a specific patient and include relationship, access level, status, and validity where appropriate. Professional caregivers should be considered in the authorization model too; the existing caregiver validations appear to expect the `family` role.

Authorization belongs in Laravel. A development demo shortcut must never grant real access to protected APIs or patient records.

## Ten feature groups from the user's feature notes

1. **Patient profile and admission management:** patients, admissions, departments, rooms, users, patient-caregiver links.
2. **Nursing care tracking:** care tasks, medication records, users, admissions.
3. **Vital-sign monitoring:** vital signs, admissions, users; the notes mention vital types, but a separate table is an open design choice.
4. **Doctor orders and medical follow-up:** clinical instructions, appointments, users, admissions.
5. **Notifications and alerts:** notifications and users. Clinical alerts may need their own lifecycle and should not automatically be treated as ordinary notifications.
6. **Patient and family portal:** users, patients, patient-caregiver links, notifications.
7. **Discharge planning:** discharge plans, admissions, appointments, clinical instructions.
8. **CareMate / coordinated family care:** care groups, group members, home-care tasks, discharge plans, users.
9. **AI care insights:** AI analyses using vital signs, care tasks, and admissions as context.
10. **Dashboards and reports:** derive views from admissions, patients, care tasks, vital signs, home-care tasks, and AI analyses; avoid tables created only to store computable totals.

### Clinical and AI boundaries

- Preserve historical vital-sign measurements and their source/author where relevant.
- Nursing tasks and medication administration are different workflows. Medication records need medication, dose, administration time, and administering user details appropriate to the chosen schema.
- Do not invent clinical thresholds. Any alert thresholds must come from approved clinical rules.
- AI is for trends, summaries, follow-up suggestions, and task coordination. It must not present itself as diagnosis or treatment. A qualified person should review consequential suggestions.
- AI task assignment may consider caregiver availability, but a human should approve suggestions.
- Keep ordinary notifications separate from clinical alerts if their priorities, acknowledgement, escalation, or audit requirements differ.

## Database ideas from the previous chat

The old conversation described a **provisional 26-table draft**, not an approved final ERD:

`users`, `user_profiles`, `roles`, `permissions`, `role_permissions`, `user_roles`, `departments`, `rooms`, `staff_departments`, `patients`, `admissions`, `patient_caregivers`, `clinical_instructions`, `appointments`, `care_tasks`, `medication_records`, `vital_types`, `vital_signs`, `notifications`, `clinical_alerts`, `discharge_plans`, `home_care_tasks`, `caregiver_availability`, `ai_analyses`, `ai_weekly_reports`, `ai_task_suggestions`.

The conversation explicitly left several choices unresolved:

- Whether to merge `user_profiles` into `users`.
- Whether roles are a single field on users or a role/permission system with join tables.
- Whether one discharge plan per admission is enough or plans need versions and approval history.
- Whether staff can belong to multiple departments.
- Whether vital types need a lookup table or a validated type field.
- Whether clinical alerts and notifications need separate tables.
- Whether AI weekly reports and task suggestions should be persisted separately or derived from analyses.

Do not create or remove schema just to match the old draft. First compare requirements with the current migrations and decide each open point based on the actual workflows. For every final table, document purpose, fields, keys, foreign keys, cardinality, nullability, indexes/uniqueness, status rules, audit data, and privacy boundaries.

## Backend observed in the current workspace

The current Laravel project is `wisal-project/backend`. The initial Phase 1 audit found 20 migration files. After the user's approved database design, four additive migrations were applied; the backend now has 24 migration files. New schema additions are `vital_types`, `clinical_alerts`, a `caregiver` user role, `vital_signs.vital_type_id`, `notifications.clinical_alert_id`, and `discharge_plans.updated_by`.

- **Project tables:** `patients`, `departments`, `rooms`, `admissions`, `patient_caregivers`, `clinical_instructions`, `care_tasks`, `medication_records`, `vital_signs`, `discharge_plans`, `appointments`, `care_groups`, `care_group_members`, `home_care_tasks`, `ai_analyses`, `notifications`.
- **Laravel/support tables:** `users`, `cache`, `jobs`, `personal_access_tokens`.

All 60 existing vital-sign rows were preserved and linked to the new catalog; the legacy `vital_signs.vital_type` string remains during the API transition. The five primary catalog entries are blood pressure, blood glucose, temperature, oxygen saturation, and heart rate. Existing `respiratory_rate` remains as an additional non-primary type.

### API surface observed

`routes/api.php` exposes public login (throttled) and protected routes under `auth:sanctum`, `admin`, or role middleware. The protected API includes:

- Authentication profile/logout.
- Admin dashboard, statistics, charts, recent activities, operational alerts, staff workload, reports, and patient journey.
- CRUD for users, departments, rooms, patients, admissions, appointments, patient-caregiver links, care groups, care-group members, notifications, and home-care tasks.
- Admission discharge/cancel and appointment cancel actions.
- Notification unread count, read, and read-all actions.
- Discharge-plan list/detail and read-oriented statistics/ready/pending/without-plan endpoints.
- Home-care-task statistics, overdue/unassigned, assign, and unassign endpoints.
- Role-scoped care tasks, clinical instructions, medication records, vital signs, and vital-type catalog.
- Clinical alert create/read/acknowledge/resolve/cancel endpoints. Alerts are manually recorded until approved clinical trigger rules exist.
- Caregiver invitation list/create/revoke/accept endpoints. Admin can invite; only the first caregiver link can also invite. Newly invited caregivers cannot invite by default.
- Discharge plan create/edit/submit/approve/cancel endpoints. Editing an approved plan returns it to pending approval.

Caregiver users can log in and accept patient-specific invitations. Caregiver-facing patient data endpoints have not been added yet; the access-level meanings (`basic`, `limited`, `full`) still need a precise product rule.

The original Admin routes remain Admin-only; additional clinician routes are role-scoped. Patient and caregiver portal routes are still missing.

### Known backend gaps from the prior local review

- `AiAnalysisController` is still scaffold-only and has no configured AI service/provider.
- Caregiver and patient portal routes are missing; per-link `basic`/`limited`/`full` meanings need to be decided before exposing clinical records.
- Home-care tasks had no observed API status/completion transition, despite status/completion fields in the table. Existing update validation did not handle completing a task.
- Notifications were manually created through the notification controller; no automatic notification triggers were found in the other controllers.
- Caregiver and care-group membership validation was family-role oriented in the Phase 1 snapshot; it now accepts the approved `caregiver` role in the Admin API.
- No full role-specific API surface for doctor, nurse, patient, or family had been implemented in the reviewed routes.

These are review findings to re-check before implementation because the workspace may change. They are not instructions to alter the database immediately.

## Backend completion checklist

Use this as a review list and update it only after inspecting and verifying actual code:

- [ ] Confirm final requirements and table-to-feature map.
- [ ] Review existing migrations and data integrity before changing schema.
- [ ] Confirm Eloquent relationships, casts, fillable/guarded fields, and deletion behavior.
- [x] Add core care-task, medication-record, vital-sign, clinical-instruction, and manual clinical-alert workflows.
- [x] Implement one editable discharge plan per admission with re-approval after edits.
- [ ] Complete caregiver access rules for family and professional caregivers if both are in scope.
- [ ] Complete caregiver/patient patient-scoped endpoints and clarify access-level meanings.
- [ ] Add appropriate validation and consistent error responses to each endpoint.
- [ ] Add notification triggers and read/acknowledgement behavior where required.
- [ ] Choose an AI provider and define persisted output/review workflow.
- [ ] Confirm dashboard/report queries use real persisted data and respect role/patient access.
- [ ] Seed clearly fake demo data only; never present it as real clinical data.
- [ ] Verify authentication, authorization, privacy, validation, and feature behavior.
- [ ] Document API endpoints and how to run the backend.

## Working style and constraints

- Prefer small Laravel methods and familiar patterns that a beginner can explain and maintain.
- Keep validation, authorization, persistence, and response construction easy to follow.
- Do not add abstractions or tables without a concrete feature need.
- Explain schema or permission changes before making them and preserve existing behavior unless the user agrees to change it.
- The current request is backend-first. Frontend integration with Axios comes after backend completion.
- The previous chat had frontend-specific choices (bilingual UI, bright medical palette, logo, preserved video landing page, five role dashboards, and a temporary frontend demo mode). Keep these as later frontend context; they do not justify bypassing backend authentication.

## Landing page context for later

The previous chat says the landing page has a WISAL/وصال identity, a medical hero video (`assets/videos/herovideo.mp4` in the old layout), intro/features/patient journey/CareMate/AI/audience/CTA/footer sections, Arabic/English support, and responsive layouts. In the current workspace the landing page is served from the Laravel Blade view and its assets are in `backend/public/wisal-site/assets`. Preserve it when working on backend features; inspect the current files before any future landing-page changes.

## Source and confidence

This reference was prepared from the user-provided pasted prior-chat summary and a read-only inspection of the current migrations and `routes/api.php`. Some details in the prior chat are proposals or historical review findings, not final approvals. Re-check code before marking work complete. The old chat refers to an ERD image for exact field-level design, but the pasted text alone does not include a verified final ERD.
