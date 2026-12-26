# Standalone nurse dashboard

Open /nurse and sign in with an existing nurse account. The public page is a login shell; all patient APIs require a valid authenticated nurse and current department shift. The dedicated view contains no doctor/admin tools or embedded credentials. Nurse and doctor tabs use separate session-storage token keys. The API/helper and visual styles are shared with the doctor page; /doctor and /backend-test remain available.

The page shows current shift/department information, permitted meals and patient search by multiword name or medical record number. The directory is paginated at 12 patients/page. It displays only admitted, existing patients in active departments covered by the nurse's active assignment. Expired, future and inactive shifts do not appear as current assignments.

Opening a patient hides the directory and shows room, department, record number and available allergy information. Three tabs organize medication checks, meal checks, and vital entry/history. Opening another patient resets the measurement form and returns to the medication tab. Refreshing a checklist after saving retains the current tab. The back button returns to the directory. Access failure after shift expiry clears the selected profile and refreshes the directory.

Medication/meal/vital rules are shared with the existing API tester: no duplicate medication/meal checks, no future-dose confirmation, ABC meal permissions, per-type vital entry limits and future/pre-admission timestamp rejection. Saved vital history remains visible; patient/family notification behavior is unchanged. No new database migration or demo data change is required.

GET /api/nursing/patients adds q/per_page/page validation, department names on current shifts and room data, and meal_context. Patient search and pagination remain within NursingAccess scope. All original write endpoints are reused.

Validation: 94 Laravel tests / 810 assertions passed. New tests cover standalone page rendering, absence of credentials/other-role tools, search/pagination, department scoping and expired shifts. A JavaScript function check using the rendered scripts exercises nurse entry, patient selection, section navigation, switching patients, preserving the current section and expired-shift behavior. /nurse, /doctor and /backend-test return HTTP 200; rendered JavaScript passes node --check. Live API checks with the existing demo nurse confirm Liyan and Adam are listed and Adam's profile/doses are accessible. Browser clicking was unavailable and is not claimed.

## Two main measurement rounds and optional extra readings

The vital form defaults to first and second main rounds per vital type, admission and hospital shift. Extra readings are unlimited and may be entered even before the main slots are complete; optional notes accompany extra readings. The form suggests the next unfilled main round and then Extra, showing current progress for the selected type. These are organizational defaults requested for the prototype, not a clinical monitoring-frequency recommendation.

Migration 000016 adds nullable nursing_round, nursing_shift_code and nursing_shift_date fields. No previous readings are reclassified or removed. Assignment uses the measurement timestamp in Asia/Amman with A 07–15, B 15–23 and C 23–07; the overnight C period keeps its starting date after midnight. All nurses share the same patient/type/period slots. The admission lock serializes main slot assignment; if a requested primary slot was already recorded, the new reading is preserved as Extra, never overwriting the old one. Existing time/value validation and access controls remain in effect.

The round and shift are included in nurse and patient/family histories. Latest validation: 98 tests, 898 assertions passed, including twelve readings in one shift, independent types, two nurses sharing slots, explicit extra requests, stale main selection and midnight/new-shift rollover. A JavaScript function check covers first/second/extra default selection and optional-note states. All three rendered pages return HTTP 200 and pass script syntax checks.
