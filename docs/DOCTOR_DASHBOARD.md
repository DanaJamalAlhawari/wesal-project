# Doctor dashboard in temporary Blade tester

After doctor login, My Patients displays hospitalized patients first and discharged patients second. Each group has independent pagination (15 patients/page) and a total count. Discharged patients are ordered by discharge date descending. The most recent admission ID per patient is used within each group; readmitted patients assigned to the doctor are excluded from that doctor's discharged group. Cancelled admissions and deleted patients do not appear.

GET /api/clinical/doctor-dashboard accepts hospital_page and discharged_page. GET /api/clinical/admissions/{admission} opens the assigned doctor's patient profile. Both routes require the doctor role. Opening another doctor's admission is forbidden.

The patient file shows patient name, medical record number, admission/discharge dates, room, available medical history/allergies and recorded diagnosis. Buttons switch between hospital medication orders/doses, the post-discharge plan, and vital signs/readings. Hospital medication entry is shown for admitted patients only. Patient selectors are locked to the selected admission; submitted medication/follow-up requests include that admission automatically. Editors support cancellation, persisted changes and existing history restrictions.

Follow-up list endpoints accept admission_id and type filters while retaining doctor ownership checks. Plan pages show requests for the selected admission only. A separate reading section lists inpatient vital signs and post-discharge monitoring requests, with author/time and previous/next navigation for readings. Patients with multiple historical stays open the latest stay represented by the dashboard; this file's medication and follow-up lists are scoped to that stay. Historical stays are retained in the backend.

The interface remains a simple temporary Blade API tester. Patient/family views refresh their request lists to show changes. No AI integration is included. The landing page was not changed.

Validation: 78 automated Laravel tests, 605 assertions passed. New coverage checks group counts, sorting, deduplication/readmission, cancelled/other-doctor exclusion, selected-profile authorization and follow-up filtering. A JavaScript function check exercises list rendering, selecting a patient, locking context, section navigation and discharged-state behavior. Rendered scripts pass node --check; /backend-test returns HTTP 200. Browser clicking was not automated.
