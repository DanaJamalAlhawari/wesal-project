<script>
let workspaceView = 'overview';
const workspaceTitles = {overview:'نظرة عامة',patients:'مرضاي',appointments:'مواعيد العيادات',requests:'طلبات ما بعد الخروج',readings:'أحدث القراءات'};
function hideWorkspacePanels() { ['workspace-overview','workspace-queue'].forEach(id => el(id).hidden = true); }
async function showWorkspace(view) {
    workspaceView = view; closeDoctorPatient(); hideWorkspacePanels(); el('doctor-dashboard').hidden = true;
    el('workspace-title').textContent = workspaceTitles[view];
    document.querySelectorAll('[data-workspace-view]').forEach(button => button.setAttribute('aria-current',button.dataset.workspaceView === view ? 'page' : 'false'));
    if (view === 'overview') { el('workspace-overview').hidden = false; await loadWorkspaceOverview(); }
    else if (view === 'patients') { el('doctor-dashboard').hidden = false; await loadDoctorDashboard(); }
    else { setupQueue(view); el('workspace-queue').hidden = false; await loadWorkspaceQueue(); }
    window.scrollTo({top:0,behavior:'smooth'});
}
async function loadWorkspaceOverview() {
    const result = await api('/clinical/doctor-workspace/overview');
    el('workspace-metrics').replaceChildren();
    [['hospital','داخل المستشفى','patients'],['discharged','خرجوا من المستشفى','patients'],['today_clinics','مواعيد العيادات اليوم','appointments'],['active_requests','طلبات رعاية نشطة','requests']].forEach(([key,label,view]) => {
        const card = document.createElement('button'); card.className = 'metric';
        const number = document.createElement('strong'), caption = document.createElement('span'); number.textContent = result.stats[key]; caption.textContent = label; card.append(number,caption); card.onclick = () => run(() => showWorkspace(view)); el('workspace-metrics').append(card);
    });
    el('workspace-updated').textContent = 'آخر تحديث: ' + displayTime(result.updated_at);
    el('workspace-due').replaceChildren(); el('workspace-next').replaceChildren();
    if (!result.due_doses.length) textRow(el('workspace-due'),'لا توجد جرعات معلّقة حان موعدها.');
    if (!result.next_clinics.length) textRow(el('workspace-next'),'لا توجد مواعيد عيادات قادمة مسجلة.');
    result.due_doses.forEach(dose => {
        const row = textRow(el('workspace-due'),patientName(dose.admission.patient));
        textRow(row,dose.medication_name + ' — ' + dose.dosage); textRow(row,'موعد الجرعة: ' + displayTime(dose.scheduled_at));
        actionButton(row,'فتح ملف المريض',() => openDoctorPatient(dose.admission_id));
    });
    result.next_clinics.forEach(item => {
        const row = textRow(el('workspace-next'),patientName(item.admission.patient)); textRow(row,item.title + ' — ' + displayTime(item.scheduled_at));
        actionButton(row,'عرض خطة المريض',() => openPatientPlan(item.admission_id));
    });
}
function patientName(patient) { return [patient?.first_name,patient?.last_name].filter(Boolean).join(' '); }
async function openPatientPlan(admissionId, requestId = null) {
    await openDoctorPatient(admissionId); showDoctorSection('plan');
    if (requestId) await editFollowUpRequest(requestId);
}
function setupQueue(view) {
    el('workspace-queue-title').textContent = workspaceTitles[view];
    el('workspace-filters').reset();
    el('queue-type-label').hidden = view !== 'requests'; el('queue-source-label').hidden = view !== 'readings';
    ['queue-status-label','queue-from-label','queue-to-label'].forEach(id => el(id).hidden = view === 'readings');
    el('queue-status').replaceChildren(new Option('الكل',''),new Option('نشط','active'),new Option('منتهي','closed'));
    if (view === 'appointments') el('queue-status').value = 'active';
    validateQueueDates();
}
function validateQueueDates() {
    const from = el('queue-from'), to = el('queue-to'); to.min = from.value;
    to.setCustomValidity(workspaceView !== 'readings' && from.value && to.value && to.value < from.value ? 'إلى تاريخ يجب ألا يسبق من تاريخ.' : '');
}
async function loadWorkspaceQueue(page = 1) {
    validateQueueDates(); if (!el('workspace-filters').reportValidity()) return;
    const query = new URLSearchParams({q:el('queue-search').value.trim(),page});
    let path;
    if (workspaceView === 'readings') { query.set('source',el('queue-source').value); path = '/clinical/doctor-workspace/readings'; }
    else {
        query.set('view',workspaceView); query.set('status',el('queue-status').value);
        if (workspaceView === 'requests') query.set('type',el('queue-type').value);
        query.set('date_from',el('queue-from').value); query.set('date_to',el('queue-to').value); path = '/clinical/doctor-workspace/queue';
    }
    const result = await api(path + '?' + query); const list = el('workspace-items'); list.replaceChildren();
    el('queue-count').textContent = 'عدد النتائج: ' + result.items.total + ' — صفحة ' + result.items.current_page + ' من ' + result.items.last_page;
    if (!result.items.data.length) textRow(list,'لا توجد نتائج مطابقة. جرّبي تغيير الفلاتر.');
    result.items.data.forEach(item => {
        const patient = item.patient || item.admission.patient;
        const row = textRow(list,patientName(patient) + ' — رقم الملف: ' + patient.medical_record_number);
        if (workspaceView === 'readings') {
            textRow(row,item.measurement + ': ' + item.value + (item.secondary_value == null ? '' : ' / ' + item.secondary_value) + ' ' + item.unit);
            textRow(row,displayTime(item.measured_at) + ' — سجّله: ' + (item.author || 'غير محدد'));
            actionButton(row,'فتح ملف المريض',async () => { await openDoctorPatient(item.admission_id); showDoctorSection('readings'); });
        } else {
            const status = item.status === 'active' ? 'نشط' : 'منتهي';
            textRow(row,item.title + ' — ' + followUpTypeLabels[item.type] + ' — ' + status);
            if (item.scheduled_at) textRow(row,'الموعد: ' + displayTime(item.scheduled_at));
            const details = document.createElement('details'), summary = document.createElement('summary'); summary.textContent = 'تفاصيل الطلب'; details.append(summary,followUpCard(item)); row.append(details);
            actionButton(row,'فتح ملف المريض',() => openPatientPlan(item.admission_id));
            actionButton(row,'تعديل الطلب',() => openPatientPlan(item.admission_id,item.id));
        }
    });
    followUpPages('workspace-pages',result.items,loadWorkspaceQueue);
}
async function enterDoctorWorkspace(user) {
    if (user.role !== 'doctor') { await api('/logout','POST'); token = ''; sessionStorage.removeItem('wisal-doctor-token'); throw new Error('هذه الصفحة مخصصة لحساب الطبيب.'); }
    current = user; sessionStorage.setItem('wisal-doctor-token',token);
    el('login-card').hidden = true; el('doctor-sidebar').hidden = false; el('doctor-logout').hidden = false; el('workspace-refresh').hidden = false;
    el('doctor-identity').textContent = 'د. ' + patientName(user);
    await loadMedicationForms(); await showWorkspace('overview'); notice('أهلًا د. ' + patientName(user) + '، بيانات مرضاك جاهزة.');
}
document.querySelectorAll('[data-workspace-view]').forEach(button => button.onclick = () => run(() => showWorkspace(button.dataset.workspaceView)));
form('workspace-filters',() => loadWorkspaceQueue());
el('workspace-filters').addEventListener('input',validateQueueDates);
button('queue-clear',async () => { setupQueue(workspaceView); await loadWorkspaceQueue(); });
button('workspace-refresh',() => showWorkspace(workspaceView));
form('doctor-login-form',async data => { const result = await api('/login','POST',data); token = result.token; el('doctor-login-form').reset(); await enterDoctorWorkspace(result.user); });
button('doctor-logout',async () => { await api('/logout','POST'); sessionStorage.removeItem('wisal-doctor-token'); location.reload(); });
if (token) run(async () => {
    try { await enterDoctorWorkspace((await api('/profile')).user); }
    catch(error) { token = ''; current = null; sessionStorage.removeItem('wisal-doctor-token'); el('login-card').hidden = false; notice('سجّل دخولك من جديد. ' + error.message,true); }
});
</script>
