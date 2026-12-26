# WISAL Backend API (current)

Base URL: `/api`. Protected requests use `Authorization: Bearer <token>` from `POST /api/login`. Laravel validates the user's active account, role, assigned admission/task, and caregiver link where applicable.

## Authentication

| Method | Endpoint | Access |
|---|---|---|
| POST | `/login` | Public; throttled |
| GET | `/profile` | Signed-in user |
| POST | `/logout` | Signed-in user |

## Admin operations

Admin-only endpoints cover `/dashboard` and its statistics/charts/reports, plus CRUD for `/users`, `/departments`, `/rooms`, `/patients`, `/admissions`, `/appointments`, `/patient-caregivers`, `/care-groups`, `/care-group-members`, `/notifications`, and `/home-care-tasks`. Existing action routes include admission discharge/cancel, appointment cancel, notification read/read-all, home-task assign/unassign, and home-task statistics/overdue/unassigned.

## Hospital and clinical workflows

| Method | Endpoint | Access | Notes |
|---|---|---|---|
| GET, POST, PUT/PATCH, DELETE | `/care-tasks` | Admin, nurse | Nurses see and update only their assigned tasks. Delete cancels rather than removes. |
| PATCH | `/care-tasks/{id}/start`, `/complete`, `/cancel` | Admin, assigned nurse | Complete accepts optional `completion_notes`. |
| GET | `/clinical-instructions` | Admin, doctor, nurse | Doctors see their instructions; nurses see instructions linked to their assigned tasks. |
| POST, PUT/PATCH, DELETE | `/clinical-instructions` | Admin, assigned doctor | Admin must select the admission's assigned doctor. Delete cancels. |
| PATCH | `/clinical-instructions/{id}/start`, `/complete` | Admin, assigned doctor | Closed instructions cannot be edited. |
| GET | `/vital-types` | Admin, doctor, nurse | Returns the active type catalog. |
| GET | `/vital-signs` | Admin, doctor, nurse | Doctor data is scoped to assigned admissions; nurse data is scoped to own readings and assigned admissions. |
| POST | `/vital-signs` | Admin, nurse | Requires `admission_id`, `vital_type_id`, `value`, `measured_at`; blood pressure also requires `secondary_value`. Units are required when no catalog default exists. |
| GET, POST | `/medication-records` | Admin, nurse | Creation requires admission, clinical instruction, medication, dose/unit, and administration time. Nurses need an assigned care task for that admission. Records are not edited/deleted. |
| GET | `/medication-records/{id}` | Admin, nurse | Nurse access is limited to own records or assigned admissions. |
| GET, POST | `/clinical-alerts` | Admin, doctor | Alerts are manually recorded. `severity` is required; no clinical thresholds are assumed. |
| GET | `/clinical-alerts/{id}` | Admin, doctor, assigned nurse | Assigned nurses may acknowledge/resolve an alert. |
| PATCH | `/clinical-alerts/{id}/acknowledge`, `/resolve` | Admin, doctor, assigned nurse | Resolve accepts optional `resolution_notes`. |
| PATCH | `/clinical-alerts/{id}/cancel` | Admin, assigned doctor | Preserves the alert record. |
| GET, POST | `/discharge-plans` | Admin, assigned doctor | One plan per admission; create starts in `draft`. |
| PUT/PATCH | `/discharge-plans/{id}` | Admin, assigned doctor | Editing an approved plan clears approval and moves it to `pending_approval`. |
| PATCH | `/discharge-plans/{id}/submit`, `/approve`, `/cancel` | Admin, assigned doctor | Submit accepts draft only; approve accepts pending approval only. |

Vital measurement request example:

```json
{
  "admission_id": 12,
  "vital_type_id": 1,
  "value": 120,
  "secondary_value": 80,
  "unit": "mmHg",
  "measured_at": "2026-12-26T10:30:00Z"
}
```

## Caregiver invitations and assigned home tasks

| Method | Endpoint | Access | Notes |
|---|---|---|---|
| GET, POST | `/patients/{patient}/caregiver-invitations` | Admin or caregiver with invite permission for that patient | POST accepts `email`, `relationship`, and optional `access_level` (`basic`, `limited`, `full`). Invitation expires after seven days; the returned URL must be shared with the invitee. |
| POST | `/caregiver-invitations/{token}/accept` | Public token flow; throttled | New user requires first/last name and confirmed password. Existing caregiver must confirm their password. One-use token. |
| DELETE | `/caregiver-invitations/{id}` | Admin or authorized inviter | Revokes pending invitation. |
| GET | `/my/home-care-tasks` | Caregiver | Only tasks assigned to the signed-in caregiver under an active patient authorization. |
| PATCH | `/my/home-care-tasks/{id}/start`, `/complete` | Assigned caregiver | Complete accepts optional `completion_notes`. |

Admin may invite for any patient. The first caregiver link may also invite; invited caregivers do not inherit that permission. Patient/caregiver routes and approved access levels are documented in `PORTAL_ACCESS.md`. Group management and distribution of home tasks remain Admin-only by user decision.

## Remaining boundaries

- AI is deferred by user decision; no external model is called.
- Clinical alert creation is manual until approved trigger rules and recipients are defined.
- In-app notifications are created for task assignment/status, appointment changes, clinical alerts and discharge plan status; no email or SMS delivery is configured.
- Patient/caregiver portal levels are implemented; see `PORTAL_ACCESS.md` for fields and clinician routes.
- Route registration and the current example tests do not prove full role-based API behavior. Add endpoint-level tests before declaring release readiness.
