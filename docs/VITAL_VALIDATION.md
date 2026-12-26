# Vital measurement entry and visibility

Nurse entry, patient/family profile history and post-discharge reading validation share the new type-specific rules in config/vitals.php via VitalMeasurements. Existing historical readings are not rewritten. No database migration is required.

## Prototype input limits

These are configurable prototype data-entry limits, NOT validated clinical normal ranges, diagnosis rules or treatment/alert thresholds. A hospital must approve the bounds, units, precision and exceptions for its population/devices before clinical use. The implementation does not reject a value merely because it is outside a normal reference interval, and generates no automatic diagnosis.

| Type | Unit | Accepted prototype values |
| --- | --- | --- |
| Blood pressure | mmHg | systolic 1–400, diastolic 1–300; whole numbers; systolic greater than diastolic |
| Glucose | mg/dL | 0–2000 |
| Body temperature | °C | 20–50 |
| Oxygen saturation | % | 0–100 |
| Heart rate | bpm | whole numbers 0–400 |
| Respiratory rate | breaths/min | whole numbers 0–150 |

Aliases of the same unit notation are normalized; conversion between Celsius/Fahrenheit or mg/dL/mmol/L is not performed. A supplied incompatible unit is rejected. Missing database default units for temperature/glucose fall back to the configured unit without changing vital_types records. Active custom types retain the generic numeric constraints and their configured unit. Zero is retained for some types rather than assuming that a critical/absent measurement is necessarily a typo.

The unit mappings and the two-component blood-pressure structure were checked against [HL7 FHIR R4 Vital Signs](https://hl7.org/fhir/R4/observation-vitalsigns.html). This reference does not prescribe the prototype numeric limits above.

## Time, saving and notifications

The API rejects future times and invalid timestamps; inpatient measurement times cannot precede admission. The nurse form provides dynamic bounds, labels, pressure components, fixed units, a current-time maximum and an admission-time minimum. Input errors are shown before submission where possible and enforced independently on the server.

A successful submission stores a VitalSign linked to the selected admission and nurse, and records a hospital activity and patient/linked-active-family notifications in the same transaction. Activity text includes the type, value(s), unit and measurement time. Rejected input creates no reading/activity/notification. The save clears only input values, reloads patient details and refreshes the persisted reading history.

The nurse has a paginated history below the measurement form (type, values, unit, time, recorder). Patient/family profile sections now render the same stored inpatient readings with pagination. Profile authorization is unchanged. The portal retains the original vital_type code field and adds measurement_type details for readable labels. Nurse access remains limited to current department shifts.

## Verification

92 Laravel tests / 788 assertions passed. Added coverage includes per-type bounds, pressure ordering/missing fields, forbidden extra values, units, absent unit defaults, future/pre-admission times, no writes on rejection, shared home-reading checks and read-back from nurse, patient and linked-family APIs. A live synthetic temperature reading (36.8 °C) was saved for Adam, admission 38, and verified in nurse history and patient 39's profile. A JavaScript function check verified changing bounds/fields/units and future-time checks. Rendered scripts for /doctor and /backend-test passed node --check and both pages returned HTTP 200. No browser click-through verification is claimed.
