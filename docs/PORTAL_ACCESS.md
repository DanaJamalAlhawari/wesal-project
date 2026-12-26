# Patient and caregiver API

The user approved these access levels. All routes require an active account and a Bearer token. The patient account can read its own patient record only. A caregiver needs an active, currently valid patient-caregiver link; revoked, future, expired, and unlinked access is denied.

Base path: `/api/portal/patients`.

| GET path | Minimum caregiver level | Returned data |
|---|---|---|
| `/` | Any valid link | Linked patient IDs and names only |
| `/{patient}` | basic | ID, name, birth date, gender |
| `/{patient}/appointments` | limited | Appointment title/type/time/duration/status; no private notes |
| `/{patient}/discharge-plans` | limited | Approved discharge instructions, home instructions, follow-up guidance |
| `/{patient}/home-care-tasks` | limited | Tasks in active patient care groups; no completion notes |
| `/{patient}/instructions` | full | Only non-cancelled instructions explicitly visible to family; patient accounts use the patient visibility flag |
| `/{patient}/vital-signs` | full | Recorded measurements, units and times; no staff notes |
| `/{patient}/medication-records` | full | Medication administration history; no staff notes |

Lists are paginated, 15 records per page. Levels inherit lower-level read privileges. This grants no clinical editing privileges. Direct Admin endpoints stay protected by their existing middleware.

Caregiver invitations cannot grant a higher access level than the inviter has. The level is checked when creating the invitation and again at acceptance. Only Admin or the authorized first caregiver may invite. Invitation rights are independent of basic/limited/full clinical read privileges.

All roles can read their own notifications through `GET /api/my/notifications` and mark only their own notification as read through `PATCH /api/my/notifications/{notification}/read`.

Validation: `PatientPortalTest` uses its own in-memory SQLite database. It checks linked-patient isolation, basic/limited denial, expired/revoked access, full-level family visibility filtering, and patient-account isolation. It never migrates or resets the local project database.

User decision: AI is deferred. Care-group creation, membership management and home-task distribution remain Admin-only. The first authorized caregiver may invite but cannot manage groups or assign tasks.

Clinician routes now include `GET /api/clinical/patients`, `/patients/{patient}`, `/admissions`, and `/appointments`. Doctors only see admissions assigned to them; nurses only see admissions linked to their assigned care tasks. Doctors may complete their own scheduled appointments with `PATCH /api/clinical/appointments/{appointment}/complete`. Doctors read their discharge plans through `GET /api/clinical/discharge-plans` and `/{dischargePlan}`.

Notifications are stored automatically for nursing tasks, home tasks, appointments, clinical alerts and discharge-plan status changes. Notifications contain generic text; access to the underlying record is checked separately. These are in-app notifications, not email/SMS. Admin may start/complete a home task through `PATCH /api/home-care-tasks/{homeCareTask}/start` or `/complete`; caregivers retain only their own task actions.

Clinical alerts remain manual; clinical trigger thresholds have not been provided. Existing tests cover selected privacy and notification behavior, not a complete system acceptance test.
