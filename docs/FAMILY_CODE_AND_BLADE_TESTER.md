# Family code flow and temporary Blade tester

## Current user-approved decision

Admin creates the patient, doctor and nurse accounts. New family members use **name + relationship + the patient's shared code**, with no email, password or PIN. `Other` requires a free-text relationship. One family member can share the same code with others.

Family identities are stored separately in `family_members`, not as new `users` accounts. This preserves a stable ID for later task attribution. Returning with the same normalized name and relationship reuses that ID. Different people should enter distinct full names. A shared code is shared access: name entry is not independent identity verification, and someone holding the code can re-enter another member's known details. This deliberately follows the approved simple flow.

Admin generates a random code once per patient; only its hash is stored. Generation/rotation returns the clear code once. Rotation changes the version and removes previous family tokens. Revoking the code removes all family sessions. Sessions last eight hours. Every family request checks the member, patient and active code version. A deactivated member cannot re-enter with the same name; stopping access for someone who still knows the shared code requires changing the code and sharing the replacement with the remaining family.

Existing caregiver-account data and older API routes are preserved for compatibility. The new tester uses `/family/join`, not email invitations. No existing accounts or clinical records were deleted. CareMate task assignment still uses its existing account-based membership; adapting task membership to the new family identities belongs to the next agreed home-care feature review. It is not represented as already integrated.

## API

| Method | Route | Access |
|---|---|---|
| GET | `/api/family/relationships` | Public dropdown options in Arabic/English |
| GET | `/api/portal/family` | Patient; own patient name, family names and code-active flag |
| POST | `/api/family/join` | Public; 8 attempts/minute; name, code, relationship, optional relationship_other |
| POST | `/api/patients/{patient}/family-code` | Admin; creates/rotates code |
| DELETE | `/api/patients/{patient}/family-code` | Admin; revokes code and sessions |
| GET | `/api/patients/{patient}/family-members` | Admin; paginated identities |
| PATCH | `/api/family-members/{familyMember}/deactivate` | Admin |
| GET | `/api/family/profile` | Family session |
| POST | `/api/family/logout` | Family session |
| GET | `/api/family/patients/{patient}` | Family session; own linked patient only |
| GET | `/api/family/patients/{patient}/appointments` | Family session |
| GET | `/api/family/patients/{patient}/discharge-plans` | Approved plans only |
| GET | `/api/family/patients/{patient}/instructions` | Explicit family visibility only |
| GET | `/api/family/patients/{patient}/vital-signs` | Family session |
| GET | `/api/family/patients/{patient}/medication-records` | Family session |

## Temporary frontend

URL: `http://127.0.0.1:8000/backend-test` while `php artisan serve` runs from backend.

- The page is available only in the local/testing environment. It is plain Blade + JavaScript with no frontend framework/build step.
- Admin login reveals account creation, patient profile creation/linking, department/room/admission forms, discharge-plan actions, family code controls, family members and report controls.
- The UI separates account creation from patient-file creation; failure of the second step does not delete the account created by the first step.
- Patient login automatically loads a family section with the patient's name and active family members. Add Family opens an inline name/relationship/shared-code form in the patient's page. There is no invitation URL, copy-link control or new-tab flow. The user explicitly removed that design.
- The inline form binds its patient ID to the authenticated patient context. A code for another patient is rejected. On successful family login, the page switches from the patient account view to the family session and prominently shows the linked patient's name. Standalone name/code login remains available on the initial page.
- The family landing panel prominently displays the server-verified patient's full name, plus the member's name and relationship. The authenticated family profile response also includes the patient's ID and name.
- Relationship `Other` reveals a required text field; changing away from Other clears/hides it.
- A family session can read only its linked patient. It cannot access Admin features or generate shared codes.
- Tokens stay in page memory. Refreshing the page clears the frontend session and asks for login again. No credentials are embedded in the Blade page. The response panel excludes token/code fields.
- Dropdowns and the admission list show the first 100 records; the member list shows the first page. This is a temporary test interface, not the final production frontend.

To remove the tester later, delete `resources/views/backend-test.blade.php` and the `/backend-test` route block from `routes/web.php`. Keep the family API and models for the real frontend. The landing page route and content were preserved.

## Validation

- Full Laravel suite: 38 tests, 163 assertions passed, including twelve family/tester cases. Family tests run the new migration against an isolated in-memory database.
- The additive migration was applied locally. No old migrations were edited or clinical records reset.
- Live HTTP test passed: Admin code issuance, Other join, returning member ID, reading own patient, denied Admin access/code generation, code revocation, old-session rejection and rejected reuse of revoked code.
- Blade returned HTTP 200 and its extracted JavaScript passed `node --check`. Browser clicking/visual testing was not performed.
- Earlier live testing verified Sara Demo's binding to demo patient 34 and the patient's name. Sharing controls were subsequently removed by user request; tests now assert that no share URL is returned and the Blade contains the inline family form instead. The existing shared code was not rotated by this UI change.
- Synthetic patient 33 and family identity remain from the successful live test; its code is revoked. A preliminary smoke-script error left synthetic patient 32 without a family code. Neither test altered existing patients.
