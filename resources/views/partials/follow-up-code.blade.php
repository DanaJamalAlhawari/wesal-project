function followUpBase() { return familyMode ? '/family/follow-up-requests' : '/portal/follow-up-requests'; }
const followUpTypeLabels = {monitoring:'متابعة العلامات الحيوية',medication:'دواء بعد الخروج',clinic:'موعد عيادة',lab:'تحليل',imaging:'صورة طبية'};
function followUpCard(item) {
    const box = document.createElement('div'); box.className = 'card';
    const title = document.createElement('h3'); title.textContent = '#' + item.id + ' — ' + item.title + ' — ' + (followUpTypeLabels[item.type] || item.type) + ' — ' + (item.status === 'active' ? 'نشط' : 'منتهي');
    box.append(title);
    function detail(label,value) { if (!value) return; const line = document.createElement('p'); line.textContent = label + ': ' + value; box.append(line); }
    if (item.type === 'medication') {
        detail('الجرعة في كل مرة', item.dosage); detail('تكرار الدواء',item.frequency); detail('مدة استخدام الدواء',item.medication_duration);
    }
    if (item.type === 'clinic') detail('موعد العيادة',item.scheduled_at ? new Date(item.scheduled_at).toLocaleString('ar-JO') : 'لم يُحدَّد موعد');
    if (item.type === 'imaging') detail('الجزء المطلوب تصويره',item.body_site);
    if (['lab','imaging'].includes(item.type)) detail('تعليمات التحضير',item.preparation);
    if (item.type === 'monitoring') {
        detail('العلامة الحيوية',item.vital_type?.label_ar || item.title); detail('الوحدة',item.unit); detail('تكرار القياس',item.frequency);
        const start = item.starts_on?.slice(0,10), end = item.ends_on?.slice(0,10);
        if (start && end) detail('مدة المتابعة',start + ' إلى ' + end + ' (' + (Math.round((Date.parse(end)-Date.parse(start))/86400000)+1) + ' يوم)');
        else { detail('تبدأ المتابعة',start); detail('تنتهي المتابعة',end); }
    }
    detail('تعليمات الطبيب',item.instructions); return box;
}
async function showFollowUpReadings(box, path, page = 1) {
    const result = await api(path + '?page=' + page);
    let list = box.querySelector('.reading-list');
    if (!list) { list = document.createElement('div'); list.className = 'reading-list'; box.append(list); }
    list.replaceChildren();
    if (!result.readings.data.length) list.textContent = 'لا توجد قراءات مسجلة بعد.';
    result.readings.data.forEach(reading => {
        const row = document.createElement('p');
        const author = reading.family_member?.name || [reading.recorded_by?.first_name, reading.recorded_by?.last_name].filter(Boolean).join(' ');
        row.textContent = reading.value + (reading.secondary_value === null ? '' : ' / ' + reading.secondary_value) + ' ' + reading.unit + ' — ' + new Date(reading.measured_at).toLocaleString('ar-JO') + ' — ' + author;
        list.append(row);
    });
    if (result.readings.current_page > 1) actionButton(list,'القراءات السابقة',() => showFollowUpReadings(box,path,page-1));
    if (result.readings.current_page < result.readings.last_page) actionButton(list,'القراءات التالية',() => showFollowUpReadings(box,path,page+1));
}
async function loadPatientFollowUps(page = 1) {
    const result = await api(followUpBase() + '?page=' + page); const list = el('patient-follow-up-list'); list.replaceChildren();
    if (!result.requests.data.length) list.textContent = 'لا توجد طلبات متابعة بعد الخروج لهذا المريض.';
    result.requests.data.forEach(item => {
        const box = followUpCard(item);
        if (item.type === 'monitoring') {
            const readings = document.createElement('button'); readings.type = 'button'; readings.textContent = 'عرض القراءات المسجلة';
            readings.onclick = () => run(() => showFollowUpReadings(box, followUpBase() + '/' + item.id + '/readings')); box.append(readings);
        }
        const now = new Date(), today = now.getFullYear() + '-' + String(now.getMonth()+1).padStart(2,'0') + '-' + String(now.getDate()).padStart(2,'0');
        const withinPeriod = (!item.starts_on || item.starts_on.slice(0,10) <= today) && (!item.ends_on || item.ends_on.slice(0,10) >= today);
        if (item.type === 'monitoring' && item.status === 'active' && !withinPeriod) {
            const message = document.createElement('p'); message.textContent = item.starts_on?.slice(0,10) > today ? 'تسجيل القراءات يبدأ في تاريخ بداية المتابعة المحدد.' : 'انتهت مدة المتابعة؛ القراءات السابقة محفوظة.'; box.append(message);
        }
        if (item.type === 'monitoring' && item.status === 'active' && withinPeriod) {
            const form = document.createElement('form');
            function field(labelText, name, type) { const label = document.createElement('label'); label.textContent = labelText; const input = document.createElement('input'); input.name = name; input.type = type; input.required = true; if (type === 'number') { input.step = '0.001'; input.min = '0'; } label.append(input); form.append(label); }
            field('القراءة (' + item.unit + ')', 'value', 'number');
            if (item.vital_type.supports_secondary_value) field('القيمة الثانية', 'secondary_value', 'number');
            field('وقت القياس', 'measured_at', 'datetime-local');
            const save = document.createElement('button'); save.textContent = 'تسجيل القراءة للطبيب'; form.append(save);
            form.onsubmit = event => { event.preventDefault(); run(async () => { const data = Object.fromEntries(new FormData(form)); data.measured_at = new Date(data.measured_at).toISOString(); await api(followUpBase() + '/' + item.id + '/readings', 'POST', data); notice('تم تسجيل القراءة وأصبحت متاحة للطبيب.'); form.reset(); }); };
            box.append(form);
        }
        list.append(box);
    });
    followUpPages('patient-follow-up-pages', result.requests, loadPatientFollowUps);
}
async function loadDoctorFollowUps(page = 1) {
    doctorFollowUpPage = page;
    const admissions = selectedDoctorAdmission ? [selectedDoctorAdmission] : (await api('/clinical/admissions')).admissions.data;
    options(el('follow-up-admission'), admissions, a => '#' + a.id + ' — ' + a.patient.first_name + ' ' + a.patient.last_name + ' — ' + a.status);
    const types = (await api('/vital-types')).vital_types;
    followUpVitalTypes = types.filter(t => t.is_active);
    const selectedVital = el('follow-up-vital').value;
    options(el('follow-up-vital'), followUpVitalTypes, t => t.label_ar);
    if (followUpVitalTypes.some(t => String(t.id) === selectedVital)) el('follow-up-vital').value = selectedVital;
    if (!el('follow-up-unit').value && el('follow-up-type').value === 'monitoring') updateFollowUpUnit();
    const result = await api('/clinical/follow-up-requests?page=' + page + (selectedDoctorAdmission ? '&admission_id=' + selectedDoctorAdmission.id : '')); const list = el('doctor-follow-up-list'); list.replaceChildren();
    result.requests.data.forEach(item => {
        const box = followUpCard(item);
        const patient = document.createElement('p'); patient.textContent = 'المريض: ' + item.admission.patient.first_name + ' ' + item.admission.patient.last_name; box.prepend(patient);
        actionButton(box,'تعديل الطلب',() => editFollowUpRequest(item.id));
        if (item.type === 'monitoring') { const read = document.createElement('button'); read.type = 'button'; read.textContent = 'عرض قراءات المريض والعائلة'; read.onclick = () => run(() => showFollowUpReadings(box, '/clinical/follow-up-requests/' + item.id + '/readings')); box.append(read); }
        if (item.status === 'active') { const close = document.createElement('button'); close.type = 'button'; close.textContent = 'إنهاء الطلب'; close.onclick = () => run(async () => { await api('/clinical/follow-up-requests/' + item.id + '/close', 'PATCH', {}); await loadDoctorFollowUps(); }); box.append(close); }
        list.append(box);
    });
    followUpPages('doctor-follow-up-pages', result.requests, loadDoctorFollowUps);
    if (selectedDoctorAdmission) await loadDoctorReadings();
}
function followUpPages(id, data, load) {
    el(id).replaceChildren();
    if (data.current_page > 1) actionButton(el(id),'السابق',() => load(data.current_page-1));
    if (data.current_page < data.last_page) actionButton(el(id),'التالي',() => load(data.current_page+1));
}
let followUpVitalTypes = [], editingFollowUp = null, doctorFollowUpPage = 1;
function updateFollowUpUnit() {
    const vital = followUpVitalTypes.find(type => String(type.id) === el('follow-up-vital').value);
    el('follow-up-unit').value = vital?.default_unit || '';
}
function validateFollowUpDates() {
    const monitoring = el('follow-up-type').value === 'monitoring';
    const start = el('follow-up-start'), end = el('follow-up-end');
    const date = new Date(), today = date.getFullYear() + '-' + String(date.getMonth()+1).padStart(2,'0') + '-' + String(date.getDate()).padStart(2,'0');
    const scheduled = el('follow-up-scheduled');
    const sameAppointment = editingFollowUp?.type === 'clinic' && scheduled.value && editingFollowUp.scheduled_at && new Date(scheduled.value).getTime() === new Date(editingFollowUp.scheduled_at).getTime();
    const sameStart = editingFollowUp?.type === 'monitoring' && start.value && start.value === editingFollowUp.starts_on?.slice(0,10);
    scheduled.min = sameAppointment && scheduled.value.slice(0,10) < today ? scheduled.value.slice(0,10) + 'T00:00' : today + 'T00:00';
    scheduled.setCustomValidity(!scheduled.disabled && scheduled.value && scheduled.value.slice(0,10) < today && !sameAppointment ? 'تاريخ موعد العيادة يجب أن يكون اليوم أو بعده.' : '');
    start.min = sameStart && start.value < today ? start.value : today; end.min = start.value || today;
    start.setCustomValidity(monitoring && start.value && start.value < today && !sameStart ? 'تاريخ بداية المتابعة يجب أن يكون اليوم أو بعده.' : '');
    end.setCustomValidity(monitoring && start.value && end.value && end.value < start.value ? 'نهاية المتابعة يجب ألا تسبق بدايتها.' : '');
    const days = Math.round((Date.parse(end.value)-Date.parse(start.value))/86400000)+1;
    el('follow-up-duration').textContent = monitoring && start.value && end.value && days > 0 ? 'مدة المتابعة: ' + days + ' يوم (شاملة يومي البداية والنهاية).' : 'حددي البداية والنهاية لحساب مدة المتابعة.';
}
function updateFollowUpForm(clear = false) {
    const type = el('follow-up-type').value;
    document.querySelectorAll('[data-follow-up-type]').forEach(group => {
        const active = group.dataset.followUpType.split(' ').includes(type); group.hidden = !active;
        group.querySelectorAll('input,select,textarea').forEach(input => {
            input.disabled = !active; input.required = active && (input.hasAttribute('data-required') || (input.name === 'scheduled_at' && type === 'clinic'));
            input.setCustomValidity('');
            if (!active || clear) input.value = '';
        });
    });
    const labels = {monitoring:['عنوان متابعة العلامات الحيوية','تكرار تسجيل القياس','تعليمات القياس والتسجيل للعائلة'],medication:['اسم الدواء بعد الخروج','تكرار استخدام الدواء','تعليمات استخدام الدواء'],clinic:['اسم العيادة / التخصص','', 'تعليمات المراجعة'],lab:['اسم التحليل المطلوب','','تعليمات الطبيب بخصوص التحليل'],imaging:['اسم الصورة المطلوبة','','تعليمات الطبيب بخصوص الصورة']};
    const selected = labels[type];
    el('follow-up-title-label').textContent = selected[0]; el('follow-up-frequency-label').textContent = selected[1]; el('follow-up-instructions-label').textContent = selected[2];
    el('follow-up-schedule-label').textContent = 'تاريخ ووقت موعد العيادة';
    el('save-follow-up').textContent = editingFollowUp ? 'حفظ تعديلات الطلب' : 'حفظ طلب ' + followUpTypeLabels[type];
    if (clear) { el('follow-up-title').value = ''; el('follow-up-instructions').value = ''; }
    if (type === 'monitoring') { if (followUpVitalTypes.length && !el('follow-up-vital').value) el('follow-up-vital').selectedIndex = 0; updateFollowUpUnit(); }
    validateFollowUpDates();
}
function resetFollowUpEditor() {
    const admission = el('follow-up-admission').value;
    editingFollowUp = null; el('follow-up-form').reset();
    el('follow-up-admission').disabled = !!selectedDoctorAdmission; el('follow-up-admission').value = selectedDoctorAdmission?.id || admission;
    el('follow-up-editor-title').textContent = 'إضافة طلب جديد'; el('cancel-follow-up-edit').hidden = true;
    updateFollowUpForm(true);
}
function followUpLocalDateTime(value) {
    if (!value) return '';
    const date = new Date(value);
    return new Date(date.getTime() - date.getTimezoneOffset()*60000).toISOString().slice(0,19);
}
async function editFollowUpRequest(id) {
    const item = (await api('/clinical/follow-up-requests/' + id)).request;
    resetFollowUpEditor(); editingFollowUp = item;
    const fields = el('follow-up-form').elements;
    if (![...el('follow-up-admission').options].some(option => option.value === String(item.admission_id))) {
        const patient = item.admission.patient;
        el('follow-up-admission').add(new Option('#' + item.admission_id + ' — ' + patient.first_name + ' ' + patient.last_name,item.admission_id));
    }
    el('follow-up-admission').value = item.admission_id; el('follow-up-admission').disabled = true;
    el('follow-up-type').value = item.type; updateFollowUpForm(true);
    if (item.vital_type && ![...el('follow-up-vital').options].some(option => option.value === String(item.vital_type_id))) el('follow-up-vital').add(new Option(item.vital_type.label_ar,item.vital_type_id));
    ['title','instructions','dosage','frequency','medication_duration','body_site','preparation','vital_type_id','unit'].forEach(key => {
        const input = fields.namedItem(key); if (input && !input.disabled) input.value = item[key] ?? '';
    });
    el('follow-up-start').value = item.starts_on?.slice(0,10) || ''; el('follow-up-end').value = item.ends_on?.slice(0,10) || '';
    el('follow-up-scheduled').value = followUpLocalDateTime(item.scheduled_at);
    el('follow-up-editor-title').textContent = 'تعديل الطلب #' + item.id + ' — ' + item.title;
    el('cancel-follow-up-edit').hidden = false; validateFollowUpDates();
    el('follow-up-form').scrollIntoView({behavior:'smooth',block:'start'});
    notice(item.readings_count ? 'عدّلي تفاصيل الطلب ومدته. القراءات السابقة محفوظة، ولا يمكن تغيير نوع قياس له قراءات أو وحدته.' : 'عدّلي الطلب ثم اضغطي حفظ تعديلات الطلب.');
}
button('cancel-follow-up-edit', async () => { resetFollowUpEditor(); notice('تم إلغاء التعديل دون حفظ.'); });
el('follow-up-type').onchange = () => updateFollowUpForm(true);
el('follow-up-vital').onchange = updateFollowUpUnit;
el('follow-up-form').addEventListener('input',validateFollowUpDates);
el('follow-up-form').addEventListener('change',validateFollowUpDates);
updateFollowUpForm();
form('follow-up-form', async data => {
    validateFollowUpDates(); if (!el('follow-up-form').reportValidity()) return;
    if (data.scheduled_at) data.scheduled_at = new Date(data.scheduled_at).toISOString();
    const wasEditing = !!editingFollowUp;
    if (selectedDoctorAdmission) data.admission_id = selectedDoctorAdmission.id;
    if (wasEditing) data.admission_id = editingFollowUp.admission_id;
    await api('/clinical/follow-up-requests' + (wasEditing ? '/' + editingFollowUp.id : ''), wasEditing ? 'PUT' : 'POST', data);
    const page = wasEditing ? doctorFollowUpPage : 1;
    resetFollowUpEditor(); notice(wasEditing ? 'تم حفظ التعديلات. تظهر للمريض والعائلة عند تحديث طلبات الطبيب.' : 'حُفظ الطلب؛ يظهر للمريض والعائلة بعد الخروج.');
    await loadDoctorFollowUps(page);
});
button('doctor-load-follow-ups', () => loadDoctorFollowUps()); button('patient-load-follow-ups', () => loadPatientFollowUps());
