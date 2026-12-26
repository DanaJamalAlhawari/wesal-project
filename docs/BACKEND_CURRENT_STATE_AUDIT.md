# WISAL Backend — Current State Audit

**Purpose:** Phase 1 inventory of the Laravel backend. This is a read-only code review snapshot, not a completion claim and not a proposed schema change.

**Inspected:** migration filenames, model relationship methods, controllers, `routes/api.php`, `AdminMiddleware`, and Laravel's registered API route list. `php artisan route:list --path=api` registered 83 API routes. No tests were run and no existing source files or landing-page files were changed during this audit.

## 1. Current structure

### Migrations / tables

There are 20 migration files. The application schema includes:

| Table | Current purpose indicated by schema/model |
|---|---|
| `users` | Accounts, role, status, profile/contact fields |
| `patients` | Patient identity/profile linked to a user |
| `departments` | Hospital departments |
| `rooms` | Department rooms and room status/capacity |
| `admissions` | Patient hospital admission, room/doctor and admission lifecycle |
| `patient_caregivers` | Patient-to-caregiver authorization link |
| `clinical_instructions` | Doctor instructions linked to admissions |
| `care_tasks` | In-hospital nursing/care tasks |
| `medication_records` | Medication administration records |
| `vital_signs` | Measurements linked to admission and recorder; type is a field, not a separate table |
| `discharge_plans` | Discharge planning and approval-related data |
| `appointments` | Patient/doctor/department and follow-up appointments |
| `care_groups` | Patient-centered care groups, optionally linked with discharge planning |
| `care_group_members` | Users participating in a care group |
| `home_care_tasks` | Scheduled tasks with assignment, status, completion fields |
| `ai_analyses` | Patient/admission analyses with review relationship |
| `notifications` | User notifications linked optionally to related records |

Laravel support migrations also define `cache` (including cache locks), `jobs` (including job batches/failed jobs), `password_reset_tokens`, `sessions`, and `personal_access_tokens`. Some support tables are created in shared Laravel migrations, so migration-file count is not the same as application-table count.

### Models and relationships

Models exist for the 16 feature tables above, plus `User`. Observed relationships connect:

- Patient ↔ user, admissions, appointments, caregiver links/caregivers, care groups, AI analyses.
- Admission ↔ patient, room, doctor, instructions, care tasks, medication records, vital signs, discharge plan, appointments, analyses.
- Department ↔ rooms, admissions, appointments; room ↔ department and admissions.
- User ↔ patient, doctor/nurse work, caregiver links, care groups, home-care tasks, analyses, notifications.
- Care group ↔ patient, discharge plan, members, home-care tasks; group member ↔ user and assigned tasks.
- Notifications ↔ related care/appointment/instruction/home-task/vital/analysis/discharge records.

These relationships are present in model methods; the audit does not confirm every relationship's behavior against a migrated database.

## 2. Authentication and route access

- `POST /api/login` is public and has `throttle:5,1`.
- Authenticated profile and logout endpoints exist.
- All other routes in `routes/api.php` are grouped under `auth:sanctum` and `admin` middleware.
- `AdminMiddleware` checks that a user has a Sanctum personal access token, role `admin`, active status, and token ability `admin`.
- There are no separate API route groups for Doctor, Nurse, Patient, or Family in the inspected route file.
- The user table has a role enum (rather than separate roles/permissions join tables in the current schema).

**Implication:** the existing API is currently an Admin API. It does not yet deliver the five role-specific product portals described in the project reference.

### Landing page route observed

In `routes/web.php`, `/` renders the `landing` Blade view, while `/admin` redirects to the frontend dev URL `http://127.0.0.1:5173/react-admin.html`. These routes were read for context and not modified. The landing page remains in the Laravel app.

## 3. Feature-by-feature status

| Feature | Present in database/models | Present API behavior | Current status |
|---|---|---|---|
| 1. Patient profile and admission | Yes: patients, admissions, departments, rooms, users, patient-caregiver links | Admin CRUD for users/departments/rooms/patients/admissions; admission discharge/cancel; patient journey endpoint | **Partially implemented** — administrator workflows exist; role-specific care team access and patient/family portal access are not exposed |
| 2. Nursing care tracking | Tables/models for `care_tasks`, `medication_records` | Admin/nurse care-task list/create/update/start/complete/cancel; admin/nurse medication record/read/create | **Core hospital workflows implemented**; caregiver home-task access remains |
| 3. Vital-sign monitoring | `vital_signs`, `vital_types` | Admin/nurse/doctor can read scoped records; admin/nurse can record; type catalog exposed | **Basic workflow implemented**; clinical thresholds remain intentionally undefined |
| 4. Doctor orders and medical follow-up | Instructions and appointments tables/models | Doctor/admin instruction create/edit/status; nurse reads task-linked instructions; appointments remain Admin-only | **Partially implemented** — appointment access for clinical roles remains |
| 5. Notifications and alerts | Notifications and clinical-alert tables | Existing notification API; alert create/read/acknowledge/resolve/cancel with role scoping | **Manual clinical alert lifecycle implemented**; automatic alert triggers and notification dispatch remain |
| 6. Patient and family portal | User/patient/caregiver/notification structures exist | Admin can manage patient-caregiver links; no patient or family-facing routes | **Not implemented as a portal**; caregiver API is admin-only |
| 7. Discharge planning | Discharge-plan table/model and relationships exist | Admin read; admin/assigned doctor create/edit/submit/approve/cancel | **Core plan lifecycle implemented**; plan changes after approval return to pending approval |
| 8. CareMate / coordinated home care | Care groups, members, home-care tasks, discharge plans and models exist | Group/member CRUD; home-task CRUD, statistics, overdue/unassigned, assign/unassign | **Partially implemented** — admin coordination exists; no caregiver-facing access and no explicit task completion/status endpoint observed |
| 9. AI care insights | `ai_analyses` table/model exists | AiAnalysisController is scaffold-only; no route | **Not implemented as API workflow** |
| 10. Dashboards and reports | Existing operational tables/models | Admin dashboard, stats, charts, activities, alerts, staff workload, reports and patient journey | **Admin dashboard implemented**; other role dashboards and their data access are absent |

## 4. Controller inventory

### Controllers with active routes and implemented methods

`AuthController`, `DashboardController`, `UserController`, `DepartmentController`, `RoomController`, `PatientController`, `AdmissionController`, `AppointmentController`, `PatientCaregiverController`, `CareGroupController`, `CareGroupMemberController`, `NotificationController`, `DischargePlanController`, and `HomeCareTaskController`.

### Controllers that still need feature work

`AiAnalysisController` remains scaffold-only. AI service/provider behavior is not defined. Caregiver/patient portal routes and access-level behavior are also not yet implemented.

## 5. Important gaps and questions for the next phases

1. Decide and implement role-specific authorization, including patient-level scoping for patient/family access; current routes are Admin-only.
2. Implement API workflows for nursing tasks, medication records, vital signs, and clinical instructions.
3. Define whether clinical alerts have a separate lifecycle/table from general notifications, then implement the approved workflow.
4. Decide how discharge plans are created, edited, approved, and whether versions/history are needed.
5. Add a safe home-care task status/completion workflow that uses the existing status and completion fields, after confirming desired transitions.
6. Decide whether caregiver membership supports only family accounts or professional care providers too.
7. Define what AI analysis does, how it is reviewed, and whether the first implementation is stored/manual or calls an external model. Do not imply autonomous diagnosis.
8. Review dashboard/report queries for role and patient privacy once role access is designed.
9. Confirm validation, filters, pagination, audit fields, deletion policies, and response conventions for the endpoints before declaring the backend complete.

## 6. Phase 1 conclusion

The project has a substantial Admin management API and database foundation, but it is not yet a complete backend for all ten features or all five roles. The next step in the agreed plan is to settle the access model and compare the existing schema with the feature requirements before changing migrations or implementing new endpoints.

## Scope notes

- This report describes code observed in the current workspace. It may become stale if the project changes.
- Route registration confirms that routes are registered; it does not prove that each endpoint has been functionally tested.
- The route-list command was informational. No tests or data mutations were performed for this audit.
- The preserved landing page was outside the scope of this read-only backend inventory.
