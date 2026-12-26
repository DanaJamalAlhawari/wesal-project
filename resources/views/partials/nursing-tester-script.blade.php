<script>
@include('partials.nursing-ui-helpers')
async function loadNursingTester() {
    el('admin-roster').hidden = familyMode || current.role !== 'admin';
    el('doctor-hospital-doses').hidden = true;
    el('nursing-dashboard').hidden = familyMode || current.role !== 'nurse';
    el('hospital-family-timeline').hidden = !(familyMode || current.role === 'patient');
    if (familyMode || current.role === 'patient') await loadHospitalHistory();
    else if (current.role === 'nurse') { await loadNursingPatients(); nursingVitalTypes = (await api('/vital-types')).vital_types; options(el('nursing-vital-type'), nursingVitalTypes, t => t.label_ar); }
    else if (current.role === 'doctor') { await loadMedicationForms(); await loadDoctorDashboard(); }
    else if (current.role === 'admin') {
        options(el('shift-nurse'), (await api('/users?role=nurse&status=active&per_page=100')).users.data, u => u.email);
        options(el('shift-department'), (await api('/departments?per_page=100')).departments.data, d => '#' + d.id + ' — ' + d.name);
        await loadShifts();
    }
}
async function loadShifts() {
    const result = await api('/nurse-shifts'); el('shift-list').replaceChildren();
    result.shifts.data.forEach(s => { const row = textRow(el('shift-list'), '#' + s.id + ' — ' + s.nurse.email + ' — ' + s.department.name + ' — ' + displayTime(s.starts_at) + ' → ' + displayTime(s.ends_at) + (s.is_active ? '' : ' (موقوف)')); if (s.is_active) actionButton(row, 'إيقاف الشفت', async () => { await api('/nurse-shifts/' + s.id + '/deactivate', 'PATCH', {}); await loadShifts(); }); });
}
form('shift-form', async data => { data.starts_at = new Date(data.starts_at).toISOString(); data.ends_at = new Date(data.ends_at).toISOString(); await api('/nurse-shifts', 'POST', data); notice('تم حفظ الشفت.'); await loadShifts(); });
el('shift-import-form').onsubmit = event => { event.preventDefault(); run(async () => {
    const response = await fetch('/api/nurse-shifts/import', {method:'POST', headers:{Authorization:'Bearer ' + token, Accept:'application/json'}, body:new FormData(event.target)});
    const result = await response.json(); el('output').textContent = JSON.stringify(result, null, 2);
    if (!response.ok) throw new Error(Object.values(result.errors || {}).flat().join('\n') || result.message);
    notice('تم استيراد ' + result.count + ' صفًا. لم يتم تكرار الشفتات المطابقة.'); await loadShifts();
}); };
button('download-shift-template', async () => { const response = await fetch('/api/nurse-shifts/template', {headers:{Authorization:'Bearer ' + token}}); if (!response.ok) throw new Error('تعذر تحميل القالب'); const url = URL.createObjectURL(await response.blob()); const a = document.createElement('a'); a.href = url; a.download = 'nurse-shifts-template.csv'; a.click(); setTimeout(() => URL.revokeObjectURL(url), 1000); });
button('refresh-shifts', loadShifts);
let previewMedicationOrder = null, editingMedicationOrder = null;
let medicationForms = {};
async function loadMedicationForms() {
    medicationForms = (await api('/clinical/medication-forms')).forms;
    const select = el('medication-form-type'); const previous = select.value;
    select.replaceChildren(new Option('اختاري نوع الدواء…', ''));
    Object.entries(medicationForms).forEach(([key, form]) => select.add(new Option(form.label, key)));
    select.value = previous; updateMedicationForm();
}
function updateMedicationForm(clear = false) {
    const type = el('medication-form-type').value, config = medicationForms[type];
    if (clear) ['order-quantity','order-description','order-site','order-infusion-volume','order-infusion-duration'].forEach(id => el(id).value = '');
    const textDose = ['topical','other'].includes(type);
    function show(label, input, visible) {
        el(label).hidden = !visible; el(input).disabled = !visible; el(input).required = visible;
        if (!visible) el(input).value = '';
    }
    show('order-quantity-label','order-quantity',!!config && !textDose);
    show('order-unit-label','order-dose-unit',!!config && !textDose);
    show('order-description-label','order-description',textDose);
    show('order-site-label','order-site',['topical','drops'].includes(type));
    show('order-infusion-volume-label','order-infusion-volume',type === 'iv');
    show('order-infusion-duration-label','order-infusion-duration',type === 'iv');
    const titles = {tablet:'عدد الحبات في كل جرعة',capsule:'عدد الكبسولات في كل جرعة',suppository:'عدد التحاميل في كل جرعة',liquid:'حجم الشراب في كل جرعة (ml)',injection:'مقدار الحقنة في كل جرعة',iv:'مقدار الدواء في التسريب',drops:'عدد القطرات في كل مرة',inhaler:'كمية البخاخ / الاستنشاق في كل مرة'};
    el('order-quantity-title').textContent = titles[type] || 'الكمية في كل مرة';
    el('order-description').placeholder = type === 'topical' ? 'وصف الكمية التي حددها الطبيب' : 'تفاصيل الجرعة كما يكتبها الطبيب';
    el('order-site').placeholder = type === 'drops' ? 'الموضع والجهة المحددان بالوصفة' : 'موضع وضع الكريم أو المرهم';
    const units = type === 'liquid' ? ['ml'] : (config?.units || []);
    const select = el('order-dose-unit'); select.replaceChildren();
    if (units.length > 1) select.add(new Option('اختاري الوحدة…',''));
    units.forEach(value => select.add(new Option(value,value)));
    // Submit a fixed unit without showing an unnecessary dropdown.
    el('order-unit-label').hidden = textDose || units.length <= 1;
    const help = {tablet:'أدخلي عدد الحبات في الجرعة الواحدة.',capsule:'أدخلي عدد الكبسولات في الجرعة الواحدة.',suppository:'أدخلي عدد التحاميل في الجرعة الواحدة.',liquid:'أدخلي حجم الشراب بالملليلتر في الجرعة الواحدة.',injection:'أدخلي مقدار الجرعة واختاري وحدته حسب الوصفة.',iv:'أدخلي مقدار الدواء ووحدته وحجم التسريب ومدته. لا يحسب النظام معدل التسريب.',topical:'اكتبي وصف الكمية وموضع الاستخدام.',drops:'أدخلي عدد القطرات وحددي الموضع والجهة.',inhaler:'أدخلي الكمية واختاري بخة أو ml حسب المستحضر.',other:'اكتبي تفاصيل الجرعة في حقل الوصف.'};
    el('medication-form-help').textContent = help[type] || 'اختاري نوع الدواء لعرض خاناته.';
    invalidateMedicationPreview();
}
el('medication-form-type').addEventListener('change', () => updateMedicationForm(true));
el('order-timezone').value = Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC';
function invalidateMedicationPreview() { previewMedicationOrder = null; el('medication-order-preview').hidden = true; }
function todayDate() {
    const date = new Date(); return date.getFullYear() + '-' + String(date.getMonth()+1).padStart(2,'0') + '-' + String(date.getDate()).padStart(2,'0');
}
function validateMedicationDates() {
    const start = el('order-start'), end = el('order-end'), today = todayDate();
    start.min = today; end.min = start.value && start.value >= today ? start.value : today;
    start.setCustomValidity(start.value && start.value < today ? 'تاريخ البداية يجب أن يكون اليوم أو بعده.' : '');
    let message = '';
    if (end.value && start.value && end.value < start.value) message = 'تاريخ النهاية يجب ألا يسبق تاريخ البداية.';
    if (start.value && end.value) {
        const days = (Date.parse(end.value) - Date.parse(start.value)) / 86400000 + 1;
        if (days > 90) message = 'مدة الوصفة لا تتجاوز 90 يومًا.';
    }
    end.setCustomValidity(message);
}
function resetMedicationEditor() {
    editingMedicationOrder = null;
    const admission = el('hospital-dose-admission').value;
    el('hospital-dose-form').reset(); el('hospital-dose-admission').value = admission;
    el('order-timezone').value = Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC';
    el('medication-editor-title').textContent = 'إضافة دواء جديد';
    el('cancel-medication-edit').hidden = true;
    el('confirm-medication-order').textContent = 'تثبيت الدواء';
    el('order-daily-times').replaceChildren(); renderDailyTimes(); updateMedicationForm(true); validateMedicationDates();
}
async function editMedicationOrder(id) {
    const order = (await api('/clinical/medication-orders/' + id)).order;
    resetMedicationEditor(); editingMedicationOrder = id;
    const fields = el('hospital-dose-form').elements;
    fields.form_type.value = order.form_type || 'other'; updateMedicationForm(true);
    for (const [key,value] of Object.entries(order)) {
        const input = fields.namedItem(key);
        if (input && !input.disabled && value !== null && !['daily_times','form_type'].includes(key)) input.value = value;
    }
    if (!order.form_type) fields.dose_description.value = [order.quantity_per_dose,order.dose_unit,order.instructions].filter(Boolean).join(' ');
    el('order-start').value = order.starts_on < todayDate() ? todayDate() : order.starts_on;
    if (el('order-end').value < el('order-start').value) el('order-end').value = el('order-start').value;
    el('order-daily-times').replaceChildren(); renderDailyTimes();
    document.querySelectorAll('.order-daily-time').forEach((input,index) => input.value = order.daily_times[index] || '');
    el('medication-editor-title').textContent = 'تعديل الدواء: ' + order.medication_name + ' (#' + id + ')';
    el('cancel-medication-edit').hidden = false;
    el('confirm-medication-order').textContent = 'تثبيت تعديلات الدواء';
    validateMedicationDates(); el('hospital-dose-form').scrollIntoView({behavior:'smooth',block:'start'});
    notice('عدّلي الوصفة وراجعي التواريخ والأوقات ثم اعملي معاينة. التثبيت يلغي الجرعات القديمة المعلقة ويولّد المواعيد الجديدة، ويحفظ سجل الجرعات المسجلة.');
}
async function loadMedicationOrders(page = 1) {
    const result = await api('/clinical/admissions/' + requiredId('hospital-dose-admission') + '/medication-orders?page=' + page);
    el('doctor-order-list').replaceChildren(); el('doctor-order-pages').replaceChildren();
    if (!result.orders.data.length) textRow(el('doctor-order-list'),'لا توجد أدوية محفوظة لهذا المريض.');
    result.orders.data.forEach(order => {
        const row = textRow(el('doctor-order-list'), '#' + order.id + ' — ' + order.medication_name + ' — ' + (medicationForms[order.form_type]?.label || '') + ' — ' + order.starts_on + ' إلى ' + order.ends_on);
        actionButton(row, 'تعديل الدواء', () => editMedicationOrder(order.id));
    });
    if (page > 1) actionButton(el('doctor-order-pages'),'السابق',() => loadMedicationOrders(page-1));
    if (page < result.orders.last_page) actionButton(el('doctor-order-pages'),'التالي',() => loadMedicationOrders(page+1));
}
button('doctor-refresh-orders', () => loadMedicationOrders());
button('cancel-medication-edit', async () => { resetMedicationEditor(); notice('تم إلغاء التعديل دون حفظ.'); });
el('hospital-dose-admission').addEventListener('change', () => run(async () => { resetMedicationEditor(); el('doctor-dose-list').replaceChildren(); await loadMedicationOrders(); }));

function renderDailyTimes() {
    const previous = [...document.querySelectorAll('.order-daily-time')].map(input => input.value);
    el('order-daily-times').replaceChildren();
    const count = Number(el('order-frequency').value);
    if (!Number.isInteger(count) || count < 1 || count > 24) return;
    for (let i = 0; i < count; i++) {
        const label = document.createElement('label'); label.textContent = 'وقت الجرعة ' + (i + 1);
        const input = document.createElement('input'); input.type = 'time'; input.className = 'order-daily-time'; input.required = true; input.value = previous[i] || '';
        label.append(input); el('order-daily-times').append(label);
    }
}
renderDailyTimes();
el('order-frequency').addEventListener('change', () => { renderDailyTimes(); invalidateMedicationPreview(); });
el('hospital-dose-form').addEventListener('input', () => { invalidateMedicationPreview(); validateMedicationDates(); });
el('hospital-dose-form').addEventListener('change', () => { invalidateMedicationPreview(); validateMedicationDates(); });
validateMedicationDates();
form('hospital-dose-form', async data => {
    if (selectedDoctorAdmission) data.admission_id = selectedDoctorAdmission.id;
    validateMedicationDates(); if (!el('hospital-dose-form').reportValidity()) return;
    data.daily_times = [...document.querySelectorAll('.order-daily-time')].map(input => input.value);
    const result = await api('/clinical/medication-orders/preview', 'POST', data);
    previewMedicationOrder = data;
    el('medication-order-summary').textContent = data.medication_name + ' — ' + (medicationForms[data.form_type]?.label || '') + ' — ' + result.dose_summary + ' — ' + data.times_per_day + ' مرات يوميًا — مجموع الجرعات: ' + result.count;
    el('medication-order-times').replaceChildren(); result.schedule.forEach(row => textRow(el('medication-order-times'), row.local_time));
    el('medication-order-preview').hidden = false; notice('هذه معاينة فقط. راجعي المواعيد ثم أكدي الحفظ.');
});
button('confirm-medication-order', async () => {
    if (!previewMedicationOrder) throw new Error('اعملي معاينة للوصفة أولًا.');
    validateMedicationDates(); if (!el('hospital-dose-form').reportValidity()) return;
    const button = el('confirm-medication-order'); button.disabled = true;
    try {
        const path = '/clinical/medication-orders' + (editingMedicationOrder ? '/' + editingMedicationOrder : '');
        const result = await api(path, editingMedicationOrder ? 'PUT' : 'POST', {...previewMedicationOrder, confirmed:true});
        resetMedicationEditor(); notice('تم تثبيت الدواء #' + result.order.id + ' وحفظ ' + result.dose_count + ' جرعة.');
        await loadMedicationOrders(); await loadDoctorDoses();
    } finally { button.disabled = false; }
});
async function loadDoctorDoses() { const result = await api('/clinical/admissions/' + requiredId('hospital-dose-admission') + '/hospital-doses'); el('doctor-dose-list').replaceChildren(); result.doses.data.forEach(d => { const row = textRow(el('doctor-dose-list'), d.medication_name + ' — ' + d.dosage + ' — ' + displayTime(d.scheduled_at) + ' — ' + d.status); if (d.status === 'pending') actionButton(row, 'إلغاء الجرعة', async () => { await api('/clinical/hospital-doses/' + d.id + '/cancel', 'PATCH', {}); await loadDoctorDoses(); }); }); }
button('doctor-refresh-doses', loadDoctorDoses);
@include('partials.nursing-care-code')
async function loadHospitalHistory() {
    await loadProfileVitals();
    const prefix = familyMode ? '/family' : '/portal'; const result = await api(prefix + '/hospital-history'); el('hospital-history').replaceChildren();
    if (!result.activities.data.length) textRow(el('hospital-history'), 'لا يوجد سجل رعاية مسجّل بعد.');
    result.activities.data.forEach(a => textRow(el('hospital-history'), a.message + ' — ' + displayTime(a.occurred_at) + ' — ' + a.performed_by.first_name + ' ' + a.performed_by.last_name));
    const notifications = await api(familyMode ? '/family/notifications' : '/my/notifications'); el('hospital-notifications').replaceChildren();
    notifications.notifications.data.forEach(n => { const row = textRow(el('hospital-notifications'), familyMode ? n.activity.message : n.title + ' — ' + n.message); if (familyMode && !n.read_at) actionButton(row, 'قرأت الإشعار', async () => { await api('/family/notifications/' + n.id + '/read', 'PATCH', {}); await loadHospitalHistory(); }); });
}
button('refresh-hospital-history', loadHospitalHistory);
</script>
