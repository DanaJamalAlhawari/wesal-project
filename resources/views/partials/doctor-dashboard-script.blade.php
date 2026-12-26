<script>
let selectedDoctorAdmission = null, hospitalPatientPage = 1, dischargedPatientPage = 1;

async function loadDoctorDashboard(hospitalPage = 1, dischargedPage = 1) {
    const result = await api('/clinical/doctor-dashboard?hospital_page=' + hospitalPage + '&discharged_page=' + dischargedPage + '&q=' + encodeURIComponent(el('doctor-search').value));
    hospitalPatientPage = result.hospital.current_page; dischargedPatientPage = result.discharged.current_page;
    renderDoctorPatients(result.hospital, 'hospital'); renderDoctorPatients(result.discharged, 'discharged');
}
function renderDoctorPatients(data, group) {
    el('doctor-' + group + '-count').textContent = data.total;
    const list = el('doctor-' + group + '-patients'); list.replaceChildren();
    if (!data.data.length) textRow(list, group === 'hospital' ? 'لا يوجد مرضى لكِ داخل المستشفى حاليًا.' : 'لا يوجد مرضى خرجوا من المستشفى ضمن قائمتك.');
    data.data.forEach(admission => {
        const row = textRow(list, admission.patient.first_name + ' ' + admission.patient.last_name + ' — رقم الملف: ' + admission.patient.medical_record_number);
        textRow(row, group === 'hospital' ? 'الغرفة: ' + (admission.room?.room_number || 'غير محددة') + ' — الدخول: ' + displayTime(admission.admission_date) : 'تاريخ الخروج: ' + displayTime(admission.discharge_date));
        actionButton(row, 'فتح ملف المريض', () => openDoctorPatient(admission.id));
    });
    const pages = el('doctor-' + group + '-pages'); pages.replaceChildren();
    function go(page) { return group === 'hospital' ? loadDoctorDashboard(page, dischargedPatientPage) : loadDoctorDashboard(hospitalPatientPage, page); }
    if (data.current_page > 1) actionButton(pages, 'السابق', () => go(data.current_page-1));
    if (data.current_page < data.last_page) actionButton(pages, 'التالي', () => go(data.current_page+1));
}
function closeDoctorPatient() {
    selectedDoctorAdmission = null;
    ['doctor-patient-file','doctor-hospital-doses','doctor-follow-up','doctor-readings-panel'].forEach(id => el(id).hidden = true);
    resetFollowUpEditor(); resetMedicationEditor();
    el('hospital-dose-admission').disabled = false;
}
function showDoctorSection(section) {
    if (!selectedDoctorAdmission) return;
    const ids = {hospital:'doctor-hospital-doses',plan:'doctor-follow-up',readings:'doctor-readings-panel'};
    if (section === 'hospital' && selectedDoctorAdmission.status !== 'admitted') return;
    Object.entries(ids).forEach(([key,id]) => el(id).hidden = key !== section);
    el(ids[section]).scrollIntoView({behavior:'smooth',block:'start'});
}
async function openDoctorPatient(id) {
    const result = await api('/clinical/admissions/' + id);
    const admission = result.admission;
    closeDoctorPatient(); selectedDoctorAdmission = admission;
    const patient = admission.patient;
    el('doctor-file-title').textContent = 'ملف المريض: ' + patient.first_name + ' ' + patient.last_name;
    const details = el('doctor-file-details'); details.replaceChildren();
    const fields = [
        ['رقم الملف',patient.medical_record_number], ['الحالة',admission.status === 'admitted' ? 'داخل المستشفى' : 'خرج من المستشفى'],
        ['الغرفة',admission.room?.room_number], ['تاريخ الدخول',displayTime(admission.admission_date)], ['تاريخ الخروج',displayTime(admission.discharge_date)],
        ['تاريخ الميلاد',patient.date_of_birth?.slice(0,10)], ['فصيلة الدم',patient.blood_type], ['الحساسية',patient.allergies],
        ['التاريخ المرضي',patient.medical_history], ['سبب الدخول',admission.admission_reason], ['التشخيص المسجل',admission.diagnosis],
    ];
    fields.forEach(([label,value]) => { if (value) textRow(details,label + ': ' + value); });
    el('doctor-patient-file').hidden = false;
    el('doctor-dashboard').hidden = true;
    if (typeof hideWorkspacePanels === 'function') hideWorkspacePanels();
    options(el('doctor-file-stay'), result.stays || [], stay => '#' + stay.id + ' — ' + (stay.status === 'admitted' ? 'داخل المستشفى' : 'خرج') + ' — ' + displayTime(stay.admission_date));
    el('doctor-file-stay').value = admission.id; el('doctor-stay-label').hidden = (result.stays || []).length < 2;
    el('doctor-tab-hospital').hidden = admission.status !== 'admitted';
    options(el('follow-up-admission'), [admission], a => '#' + a.id + ' — ' + patient.first_name + ' ' + patient.last_name);
    el('follow-up-admission').value = admission.id; resetFollowUpEditor();
    options(el('hospital-dose-admission'), [admission], a => '#' + a.id + ' — ' + patient.first_name + ' ' + patient.last_name);
    el('hospital-dose-admission').value = admission.id; resetMedicationEditor(); el('hospital-dose-admission').disabled = true;
    await loadDoctorFollowUps();
    if (admission.status === 'admitted') { await loadMedicationOrders(); await loadDoctorDoses(); }
    showDoctorSection(admission.status === 'admitted' ? 'hospital' : 'plan');
    el('doctor-patient-file').scrollIntoView({behavior:'smooth',block:'start'});
    notice('فُتح ملف ' + patient.first_name + ' ' + patient.last_name + '. الأقسام مرتبطة بدخول هذا المريض فقط.');
}
async function loadDoctorReadings(page = 1) {
    if (!selectedDoctorAdmission) return;
    await loadDoctorHospitalVitals();
    const result = await api('/clinical/follow-up-requests?admission_id=' + selectedDoctorAdmission.id + '&type=monitoring&page=' + page);
    const list = el('doctor-patient-readings'); list.replaceChildren();
    if (!result.requests.data.length) textRow(list,'لا توجد طلبات متابعة علامات حيوية لهذا الدخول.');
    result.requests.data.forEach(item => {
        const box = followUpCard(item);
        actionButton(box,'عرض القراءات المسجلة وأصحابها', () => showFollowUpReadings(box,'/clinical/follow-up-requests/' + item.id + '/readings'));
        list.append(box);
    });
    followUpPages('doctor-readings-pages', result.requests, loadDoctorReadings);
}
async function loadDoctorHospitalVitals(page = 1) {
    if (!selectedDoctorAdmission) return;
    const result = await api('/vital-signs?admission_id=' + selectedDoctorAdmission.id + '&page=' + page);
    const list = el('doctor-hospital-vitals'); list.replaceChildren();
    if (!result.vital_signs.data.length) textRow(list,'لا توجد علامات حيوية مسجلة لهذا الدخول.');
    result.vital_signs.data.forEach(reading => {
        const author = reading.recorded_by ? [reading.recorded_by.first_name,reading.recorded_by.last_name].join(' ') : '';
        textRow(list,(reading.vital_type?.label_ar || 'قياس') + ': ' + reading.value + (reading.secondary_value == null ? '' : ' / ' + reading.secondary_value)
            + ' ' + reading.unit + ' — ' + displayTime(reading.measured_at) + (author ? ' — سجّله: ' + author : ''));
    });
    followUpPages('doctor-vital-pages', result.vital_signs, loadDoctorHospitalVitals);
}
button('doctor-tab-hospital', async () => showDoctorSection('hospital'));
button('doctor-tab-plan', async () => showDoctorSection('plan'));
button('doctor-tab-readings', async () => { await loadDoctorReadings(); showDoctorSection('readings'); });
button('doctor-close-file', async () => { closeDoctorPatient(); el('doctor-dashboard').hidden = false; el('doctor-dashboard').scrollIntoView({behavior:'smooth'}); });
button('doctor-refresh-dashboard', async () => { closeDoctorPatient(); await loadDoctorDashboard(); });
button('doctor-refresh-readings', () => loadDoctorReadings());
form('doctor-patient-search', async () => { closeDoctorPatient(); await loadDoctorDashboard(); });
button('doctor-clear-search', async () => { el('doctor-search').value = ''; await loadDoctorDashboard(); });
el('doctor-file-stay').addEventListener('change', () => run(() => openDoctorPatient(requiredId('doctor-file-stay'))));
</script>
