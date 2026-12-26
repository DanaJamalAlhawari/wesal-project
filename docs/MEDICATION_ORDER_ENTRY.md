# Hospital medication prescription entry

The doctor tester now uses a single prescription form instead of saving every scheduled dose manually. This is a software workflow; all clinical values and times must be explicitly supplied by the doctor.

Fields: admission, medication name, strength and unit, quantity per dose and unit, administration route, times per day, explicit daily clock times, start/end dates (inclusive), timezone and instructions.

The new `form_type` dropdown supports tablet, capsule, oral liquid, injection, IV infusion, topical cream/ointment, suppository, drops, inhaler and other. `GET /api/clinical/medication-forms` supplies labels, allowed dose units and route options. The UI changes the fields and clears stale type-specific values when switching types; the API validates compatible units/routes independently.

Tablets/capsules/suppositories use counts; liquids/injections/infusions/drops/inhalers use an explicitly selected compatible dose unit. Topical/other use a required descriptive dose instead of a mandatory tablet count. The Blade form has no concentration or administration-route controls for any type; these fields remain optional in the API for compatibility with existing clients. Topical/drops require the application site/side. IV infusion requires explicit volume in ml and duration in minutes; no infusion rate, dilution, quantity conversion or clinical dose is computed or recommended. All values come from the doctor.

Migration 000013 adds type-specific fields and makes quantity/concentration nullable for descriptive topical/other orders. Existing orders remain readable. Generated dose instructions preserve the full type/route/site/infusion/descriptive information for the nurse; the short checklist dosage line may truncate long free text, so the full instruction is also shown.

The browser supplies timezone automatically through a hidden field; the form and preview have no visible timezone control. Count labels are specific to tablet/capsule/suppository. Oral liquid uses ml; drops use drop count plus site. Fixed units are submitted automatically without an extra visible selector. Injection/inhaler/infusion expose compatible units. Frequency only controls the number of time inputs; it never chooses a dosing interval. A twice-daily prescription needs two distinct times. All selected daily times repeat over the inclusive date range. Earlier clock times on the selected current date are accepted and included; past start dates remain rejected. The prototype supports up to 90 days and 1000 doses per prescription. Numeric fields support three decimal places; equivalent numeric strings are normalized before duplicate checks.

## API and persistence

- POST `/api/clinical/medication-orders/preview`: validates the current doctor's assignment and active admission, then returns local and UTC timestamps and a dose count. It saves nothing.
- POST `/api/clinical/medication-orders`: accepts the same payload plus `confirmed: true`. The server revalidates/rebuilds the schedule within a transaction, locks the admission, rejects conflicting identical existing doses, creates `hospital_medication_orders` and all linked `hospital_medication_doses` atomically.
- Existing individual-dose endpoints remain compatible for prior data/API tests. The new Blade form uses the prescription endpoints.
- Nurses continue checking individual due doses. Pending doses appear before recorded doses so completed entries do not push all remaining doses off the first page. Notifications and patient history remain tied to actual administration/checks, not prescription creation.

The UI requires Preview before Confirm. Any edit invalidates the preview. Server-side confirmation is required even when the endpoint is called directly; this is an explicit confirmation flag, not a separately stored preview token. The nurse view remains paginated (50 entries per API page), with previous/next controls in the temporary UI.

## Checks

- Four new isolated tests cover a six-dose preview with no writes, timezone conversion, atomic generation, duplicate submission, nurse visibility, explicit unique times, confirmation, wrong doctor, past start dates and size limits.
- Full Laravel suite after medication-form changes: 65 tests, 374 assertions passed. All ten types also save without concentration or route; a JavaScript field-state check covers visibility, disabled fields, fixed units and clearing values when changing types. Type tests cover dropdown metadata, topical persistence without tablet quantities, explicit IV fields preserved in nurse instructions, incompatible units/missing site, and previewing all ten supported forms.
- Live HTTP preview against the existing synthetic admission 35 returned six timestamps for two explicit daily times over three days. No live medication order was saved in that check.
- Both rendered Blade scripts passed `node --check`; the page returned HTTP 200. Browser clicking for this form was not automated.
- Additive migration 000012 was applied locally; existing orders/doses and original migrations were preserved.

Migration 000014 makes administration_route nullable without changing historical values. No clinical route is inferred when the form omits it.

## Editing and date validation

The doctor sees a paginated saved-order list for the selected active admission, with an edit button per order. GET /api/clinical/admissions/{admission}/medication-orders lists orders; GET /api/clinical/medication-orders/{order} loads the editor; PUT /api/clinical/medication-orders/{order} replaces the prescription using the full validated payload plus confirmed=true. The admission cannot change. Current assigned doctor authorization is checked again inside the transaction.

Editing cancels all pending doses belonging to the order, including overdue unchecked doses, and generates the replacement schedule. Given/not_given/cancelled historical dose rows retain their original drug details and nurse records. Failed validation or duplicate conflicts roll back the entire operation. Switching forms clears irrelevant parent fields. No historical dose rows are deleted.

Both the UI and API reject past start dates, end before start, ranges above 90 days while allowing any clock time on the selected day. The server uses the submitted timezone. The UI uses the browser timezone for new orders. When editing an old order, choose a current or future start date; earlier clock times today are allowed. Save buttons read تثبيت الدواء and تثبيت تعديلات الدواء. Cancel edit discards unsaved changes.

The nursing checklist renders a separate card per scheduled dose, with drug name, dose amount, scheduled date/time, dose ID, instructions and Arabic status. Each checkbox identifies the drug and scheduled time. Recorded given checks remain checked and disabled; future checks are disabled. Recorded rows show recorder name, recording time and notes. Patient/family activity messages include the scheduled timestamp (with UTC offset) and dose ID, distinguishing repeated doses of the same drug. A regression test checks that only the selected dose changes; a JavaScript rendering check verifies future/recorded checkbox states and the exact endpoint selected.

Clock-time restriction removed from order creation, preview and editing: an 08:00 dose can be scheduled at noon for the same day. Date checks, valid time format, distinct daily slots and matching frequency still apply. Nurse administration still follows its existing due-time rule.
