let selectedNurseSection = 'medication', nursingRounds = null;
async function loadNursingPatients(page = 1) {
    const result = await api('/nursing/patients?per_page=12&page=' + page + '&q=' + encodeURIComponent(el('nurse-search').value.trim()));
    el('nursing-patients').replaceChildren(); el('nurse-shift-summary').replaceChildren();
    result.shifts.forEach(shift => textRow(el('nurse-shift-summary'), 'القسم: ' + (shift.department?.name || shift.department_id) + ' — من ' + displayTime(shift.starts_at) + ' حتى ' + displayTime(shift.ends_at)));
    if (!result.shifts.length) textRow(el('nurse-shift-summary'),'لا يوجد شفت فعّال لك حاليًا.');
    if (!result.admissions.data.length) textRow(el('nursing-patients'),result.shifts.length ? 'لا يوجد مرضى مطابقون للبحث في قسمك.' : 'يظهر المرضى عند بدء شفت فعّال في قسمهم.');
    result.admissions.data.forEach(admission => {
        const row = nursingChecklistCard(el('nursing-patients'),admission.patient.first_name + ' ' + admission.patient.last_name,'داخل المستشفى','given');
        textRow(row,'رقم الملف: ' + admission.patient.medical_record_number + ' — الغرفة: ' + (admission.room?.room_number || 'غير محددة'));
        actionButton(row,'فتح ملف المريض',() => loadNursingDetails(admission.id));
    });
    el('nurse-patient-pages').replaceChildren();
    nursingChecklistNote(el('nurse-patient-pages'),'عدد النتائج: ' + result.admissions.total);
    if (result.admissions.current_page > 1) actionButton(el('nurse-patient-pages'),'السابق',() => loadNursingPatients(page-1));
    if (result.admissions.current_page < result.admissions.last_page) actionButton(el('nurse-patient-pages'),'التالي',() => loadNursingPatients(page+1));
    if (typeof updateNurseOverview === 'function') updateNurseOverview(result);
}
function showNurseSection(section) {
    selectedNurseSection = section;
    ['medication','meals','vitals'].forEach(key => el('nurse-section-' + key).hidden = key !== section);
    document.querySelectorAll('[data-nurse-section]').forEach(button => button.setAttribute('aria-current',button.dataset.nurseSection === section ? 'page' : 'false'));
}
function returnToNursePatients() {
    selectedNursingAdmission = null; el('nursing-details').hidden = true; el('nurse-directory').hidden = false;
    if (typeof updateNurseNavigation === 'function') updateNurseNavigation();
}
form('nurse-patient-search',() => loadNursingPatients());
button('nurse-clear-search',async () => { el('nurse-search').value = ''; await loadNursingPatients(); });
button('nurse-back-patients',async () => { returnToNursePatients(); await loadNursingPatients(); });
document.querySelectorAll('[data-nurse-section]').forEach(button => button.addEventListener('click',() => showNurseSection(button.dataset.nurseSection)));
function nursingChecklistCard(parent,title,status,key) {
    const card = document.createElement('article'); card.className = 'nursing-check-card';
    const header = document.createElement('div'); header.className = 'nursing-check-header';
    const heading = document.createElement('strong'); heading.textContent = title;
    const badge = document.createElement('span'); badge.className = 'nursing-check-status'; badge.dataset.status = key; badge.textContent = status;
    header.append(heading,badge); card.append(header); parent.append(card); return card;
}
function nursingChecklistNote(parent,text) { const note = document.createElement('small'); note.className = 'nursing-check-note'; note.textContent = text; parent.append(note); }
async function loadNursingDetails(id, page = 1) {
    const changed = Number(selectedNursingAdmission) !== Number(id);
    let result;
    try { result = await api('/nursing/admissions/' + id + '?page=' + page); }
    catch(error) { if (error.status === 403 || error.status === 409) { returnToNursePatients(); await loadNursingPatients(); } throw error; }
    selectedNursingAdmission = id; el('nursing-details').hidden = false; el('nurse-directory').hidden = true;
    if (changed) { el('nursing-vital-form').reset(); updateNursingVital(); showNurseSection('medication'); }
    el('nursing-patient-title').textContent = result.admission.patient.first_name + ' ' + result.admission.patient.last_name;
    if (typeof updateNurseNavigation === 'function') updateNurseNavigation();
    nursingRounds = result.vital_rounds; updateNursingRoundChoice();
    const patient = result.admission.patient;
    el('nursing-patient-info').replaceChildren();
    [['رقم الملف',patient.medical_record_number],['القسم',result.admission.room.department?.name],['الغرفة',result.admission.room.room_number],['الحساسية',patient.allergies]].forEach(([name,value]) => { if (value) textRow(el('nursing-patient-info'),name + ': ' + value); });
    el('nursing-measured-at').min = nursingLocalDateTime(result.admission.admission_date);
    validateNursingVital();
    el('nursing-doses').replaceChildren();
    const doseStates = {pending:'بانتظار الإعطاء',given:'تم إعطاء الجرعة',not_given:'لم تُعطَ الجرعة',cancelled:'ملغاة'};
    if (!result.doses.data.length) textRow(el('nursing-doses'),'لا توجد جرعات مسجلة لهذا المريض.');
    result.doses.data.forEach(d => {
        const description = d.medication_name + ' — ' + d.dosage + ' — موعد الجرعة: ' + displayTime(d.scheduled_at);
        const row = nursingChecklistCard(el('nursing-doses'), d.medication_name, doseStates[d.status] || d.status, d.status);
        textRow(row,'الجرعة: ' + d.dosage);
        textRow(row,'موعد الجرعة: ' + displayTime(d.scheduled_at));
        if (d.recorded_at) {
            const author = d.recorder ? ' — ' + d.recorder.first_name + ' ' + d.recorder.last_name : '';
            nursingChecklistNote(row,'سُجلت: ' + displayTime(d.recorded_at) + author);
            if (d.notes) textRow(row,'الملاحظات / سبب عدم الإعطاء: ' + d.notes);
        }
        if (d.status === 'pending' || d.status === 'given' || d.status === 'not_given') {
            const label = document.createElement('label'), check = document.createElement('input');
            check.type = 'checkbox'; check.style.width = 'auto'; check.checked = d.status === 'given';
            const due = new Date(d.scheduled_at) <= new Date();
            check.disabled = d.status !== 'pending' || !due;
            label.className = 'nursing-check-action'; check.setAttribute('aria-label','تأكيد إعطاء ' + description);
            label.append(check, document.createTextNode(d.status === 'given' ? ' تم إعطاء الجرعة' : d.status === 'not_given' ? ' لم تُعطَ الجرعة' : ' أعطيت الجرعة')); row.append(label);
            if (d.status === 'pending' && !due) nursingChecklistNote(row,'لم يحن موعد هذه الجرعة بعد.');
            if (d.status === 'pending' && due) {
                check.onchange = () => { if (!check.checked) return; run(async () => { check.disabled = true; try {
                    await api('/nursing/doses/' + d.id + '/check', 'PATCH', {status:'given'});
                    notice('تم تسجيل إعطاء: ' + description + '، وإشعار المريض والعائلة.'); await loadNursingDetails(id,page);
                } catch (e) { check.checked = false; check.disabled = false; throw e; } }); };
                actionButton(row, 'لم تُعطَ الجرعة', async () => {
                    const notes = prompt('سبب عدم إعطاء: ' + description); if (!notes?.trim()) return;
                    await api('/nursing/doses/' + d.id + '/check', 'PATCH', {status:'not_given', notes});
                    notice('تم تسجيل عدم إعطاء: ' + description); await loadNursingDetails(id,page);
                });
            }
        }
    });
    el('nursing-dose-pages').replaceChildren();
    textRow(el('nursing-dose-pages'),'صفحة الجرعات ' + result.doses.current_page + ' من ' + result.doses.last_page);
    if (page > 1) actionButton(el('nursing-dose-pages'),'الجرعات السابقة',() => loadNursingDetails(id,page-1));
    if (page < result.doses.last_page) actionButton(el('nursing-dose-pages'),'الجرعات التالية',() => loadNursingDetails(id,page+1));
    el('nursing-meals').replaceChildren();
    const context = result.meal_context;
    const allowed = context.allowed_meals;
    const available = allowed.map(meal => mealNames[meal]).join(' و');
    el('nursing-meal-summary').textContent = 'الشفت ' + context.code + ' — ' + context.label + ' (' + context.hours + ') — ' + context.meal_date + ' بتوقيت عمّان. ' + (available ? 'المتاح: ' + available + '.' : 'لا توجد وجبة رئيسية مجدولة.');
    Object.entries(mealNames).forEach(([meal,name]) => {
        const saved = result.meals.find(item => item.meal === meal);
        const permitted = allowed.includes(meal);
        const status = saved ? (saved.status === 'eaten' ? 'تناول الوجبة' : 'لم يتناول الوجبة') : permitted ? 'بانتظار التسجيل' : 'خارج الشفت';
        const row = nursingChecklistCard(el('nursing-meals'),name,status,saved?.status || (permitted ? 'pending' : 'cancelled'));
        const label = document.createElement('label'), check = document.createElement('input');
        label.className = 'nursing-check-action'; check.type = 'checkbox'; check.checked = saved?.status === 'eaten';
        check.disabled = !!saved || !permitted; check.setAttribute('aria-label','تسجيل تناول ' + name + ' للمريض ' + patient.first_name + ' ' + patient.last_name);
        label.append(check,document.createTextNode(' تناول ' + name)); row.append(label);
        if (saved) nursingChecklistNote(row,'سُجلت: ' + displayTime(saved.recorded_at));
        else if (!permitted) nursingChecklistNote(row,'هذه الوجبة غير متاحة في الشفت الحالي.');
        else {
            check.onchange = () => { if (!check.checked) return; run(async () => { check.disabled = true; try {
                await api('/nursing/admissions/' + id + '/meals','POST',{meal,status:'eaten'});
                notice('تم تسجيل ' + name + ' وإشعار المريض والعائلة.'); await loadNursingDetails(id,page);
            } catch(error) { check.checked = false; check.disabled = false; throw error; } }); };
            actionButton(row,'لم يتناول ' + name,async () => { await api('/nursing/admissions/' + id + '/meals','POST',{meal,status:'not_eaten'}); await loadNursingDetails(id,page); });
        }
    });
    await loadNurseVitals();
    showNurseSection(selectedNurseSection);
    if (changed) el('nursing-details').scrollIntoView({behavior:'smooth',block:'start'});
}
function nursingLocalDateTime(value = new Date()) {
    const date = new Date(value);
    return new Date(date.getTime()-date.getTimezoneOffset()*60000).toISOString().slice(0,16);
}
function updateNursingVital() {
    const type = nursingVitalTypes.find(item => String(item.id) === el('nursing-vital-type').value);
    const limits = type?.validation, second = !!type?.supports_secondary_value;
    el('nursing-second-label').hidden = !second; el('nursing-second').disabled = !second; el('nursing-second').required = second;
    el('nursing-value').value = ''; el('nursing-second').value = '';
    el('nursing-value-label').textContent = limits?.label || 'القراءة'; el('nursing-second-title').textContent = limits?.secondary_label || 'القراءة الثانية';
    for (const [id,min,max] of [['nursing-value',limits?.min ?? 0,limits?.max ?? 9999999.999],['nursing-second',limits?.secondary_min ?? 0,limits?.secondary_max ?? 9999999.999]]) {
        el(id).min = min; el(id).max = max; el(id).step = limits?.step || '0.001';
    }
    el('nursing-unit').value = type?.default_unit || ''; el('nursing-unit').readOnly = !!limits;
    el('nursing-vital-help').textContent = limits ? 'حدود إدخال هذا النوع: ' + limits.min + ' إلى ' + limits.max + ' ' + limits.unit + (second ? '، والثانية: ' + limits.secondary_min + ' إلى ' + limits.secondary_max : '') + '. هذه ليست حدود الطبيعي للمريض.' : '';
    updateNursingRoundChoice(); validateNursingVital();
}
function validateNursingVital() {
    const time = el('nursing-measured-at'), value = el('nursing-value'), second = el('nursing-second');
    time.max = nursingLocalDateTime();
    time.setCustomValidity(time.value && new Date(time.value) > new Date() ? 'وقت القياس لا يمكن أن يكون بالمستقبل.' : '');
    value.setCustomValidity(''); second.setCustomValidity('');
    const type = nursingVitalTypes.find(item => String(item.id) === el('nursing-vital-type').value);
    if (type?.code === 'blood_pressure' && value.value !== '' && second.value !== '' && Number(second.value) >= Number(value.value)) second.setCustomValidity('الضغط الانبساطي يجب أن يكون أقل من الانقباضي.');
}
function updateNursingRoundChoice() {
    const typeId = Number(el('nursing-vital-type').value);
    const progress = nursingRounds?.types.find(item => Number(item.type_id) === typeId);
    const select = el('nursing-vital-round');
    select.querySelector('[value="first"]').disabled = !!progress?.first;
    select.querySelector('[value="second"]').disabled = !!progress?.second;
    select.value = !progress?.first ? 'first' : !progress?.second ? 'second' : 'extra';
    el('nursing-round-summary').textContent = nursingRounds ? 'الشفت ' + nursingRounds.code + ' — ' + nursingRounds.date + ' · لهذا النوع: الأولى ' + (progress?.first ? 'مسجّلة' : 'لم تسجّل') + '، الثانية ' + (progress?.second ? 'مسجّلة' : 'لم تسجّل') + '، إضافية: ' + (progress?.extra || 0) + '. يمكن تسجيل قراءات إضافية بدون حد للعدد.' : 'جولتان أساسيتان لكل نوع قياس بالشفت، وقراءات إضافية بدون حد للعدد.';
    updateExtraReadingNotes();
}
function updateExtraReadingNotes() {
    const extra = el('nursing-vital-round').value === 'extra';
    el('nursing-extra-notes-label').hidden = !extra; el('nursing-extra-notes').disabled = !extra;
    if (!extra) el('nursing-extra-notes').value = '';
}
el('nursing-vital-round').addEventListener('change',updateExtraReadingNotes);
el('nursing-vital-type').onchange = updateNursingVital;
el('nursing-vital-form').addEventListener('input',validateNursingVital);
form('nursing-vital-form',async data => {
    if (!selectedNursingAdmission) throw new Error('اختاري المريض أولًا');
    validateNursingVital(); if (!el('nursing-vital-form').reportValidity()) return;
    data.admission_id = selectedNursingAdmission; data.measured_at = new Date(data.measured_at).toISOString();
    await api('/vital-signs','POST',data);
    el('nursing-value').value = ''; el('nursing-second').value = ''; el('nursing-measured-at').value = ''; el('nursing-extra-notes').value = '';
    await loadNursingDetails(selectedNursingAdmission);
    notice('تم حفظ القراءة في ملف المريض، وهي ظاهرة بالسجل أدناه، وأُرسل الإشعار داخل المنصة للعائلة المفعّلة.');
});
function renderVitalHistory(listId,pagesId,result,load) {
    const list = el(listId); list.replaceChildren(); el(pagesId).replaceChildren();
    if (!result.data.length) nursingChecklistNote(list,'لا توجد قراءات مسجلة بعد.');
    result.data.forEach(reading => {
        const label = reading.measurement_type?.label_ar || reading.vital_type?.label_ar || (typeof reading.vital_type === 'string' ? reading.vital_type : 'قياس');
        const card = nursingChecklistCard(list,label,'محفوظة','given');
        textRow(card,reading.value + (reading.secondary_value == null ? '' : ' / ' + reading.secondary_value) + ' ' + reading.unit);
        nursingChecklistNote(card,'وقت القياس: ' + displayTime(reading.measured_at));
        if (reading.nursing_round) nursingChecklistNote(card,({first:'الجولة الأولى',second:'الجولة الثانية',extra:'قراءة إضافية'}[reading.nursing_round]) + ' — شفت ' + reading.nursing_shift_code + ' — ' + reading.nursing_shift_date);
        if (reading.notes) nursingChecklistNote(card,reading.notes);
        if (reading.recorded_by?.first_name) nursingChecklistNote(card,'سجّلها: ' + reading.recorded_by.first_name + ' ' + reading.recorded_by.last_name);
    });
    if (result.current_page > 1) actionButton(el(pagesId),'السابق',() => load(result.current_page-1));
    if (result.current_page < result.last_page) actionButton(el(pagesId),'التالي',() => load(result.current_page+1));
}
async function loadNurseVitals(page = 1) {
    if (!selectedNursingAdmission) return;
    const result = await api('/vital-signs?admission_id=' + selectedNursingAdmission + '&page=' + page);
    renderVitalHistory('nurse-vital-list','nurse-vital-pages',result.vital_signs,loadNurseVitals);
}
async function loadProfileVitals(page = 1) {
    let patient = familyMode ? current.patient_id : (typeof patientContextId !== 'undefined' ? patientContextId : null);
    if (!patient) patient = (await api('/portal/patients')).patients.data[0]?.id;
    if (!patient) return;
    const result = await api((familyMode ? '/family' : '/portal') + '/patients/' + patient + '/vital-signs?page=' + page);
    renderVitalHistory('profile-vital-list','profile-vital-pages',result.vital_signs,loadProfileVitals);
}
button('nurse-refresh-vitals',() => loadNurseVitals());
button('refresh-profile-vitals',() => loadProfileVitals());
button('refresh-nursing',() => loadNursingPatients());
