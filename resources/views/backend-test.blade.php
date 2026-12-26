<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>WISAL — تجربة الـBackend</title>
    <style>
        *{box-sizing:border-box}body{font-family:Tahoma,Arial,sans-serif;background:#f3f7f7;color:#183b45;margin:0;line-height:1.7}
        main{max-width:1100px;margin:auto;padding:24px}header,.card{background:white;border:1px solid #d5e3e5;border-radius:10px;padding:20px;margin-bottom:16px}
        h1{font-size:23px;margin:0}h2{font-size:18px;margin-top:0}h3{font-size:16px}label{display:block;margin:10px 0 4px}input,select,textarea,button{font:inherit;border-radius:5px;padding:9px;max-width:100%}
        input,select,textarea{border:1px solid #b7cbcf;width:100%;background:white}button{background:#087d7a;color:white;border:0;cursor:pointer;margin:10px 0 0 6px}button:disabled{opacity:.5;cursor:wait}
        .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(290px,1fr));gap:16px}.muted{font-size:13px;color:#58717a}.actions{display:flex;flex-wrap:wrap;gap:6px}.danger{background:#a43b3b}a{color:#087d7a}
        pre{background:#122b34;color:#d8f5e7;padding:15px;border-radius:5px;overflow:auto;max-height:400px;white-space:pre-wrap;overflow-wrap:anywhere;direction:ltr;text-align:left}
        #notice{padding:12px;border-radius:5px;background:#e3f5ed;white-space:pre-wrap}#notice.error{background:#ffe8e8;color:#8a1d1d}[hidden]{display:none!important}.person{padding:8px;border-bottom:1px solid #e4eeee}
        code{direction:ltr;display:inline-block}#shared-code{font-size:23px;letter-spacing:2px;direction:ltr}details{margin-top:14px}small{display:block}
        #family-patient-name{background:#e3f5ed;border-radius:6px;padding:14px;font-size:22px}
    </style>
</head>
<body><main>
<header>
    <h1>وصال — صفحة تجربة الـBackend</h1>
    <p class="muted">واجهة مؤقتة محلية لتجربة Feature 1. كل العمليات تُرسل إلى Laravel API وتُحفظ فعلًا في قاعدة البيانات.</p>
    <div id="session">لم يتم تسجيل الدخول</div>
    <button id="logout" hidden>تسجيل الخروج</button>
    <a href="/">الـLanding page</a>
</header>
<p id="notice" role="status" aria-live="polite">ابدئي بحساب الأدمن، أو انضمي كفرد من العائلة باستخدام الكود.</p>

<section id="auth" class="grid">
    <form id="login-form" class="card">
        <h2>دخول الأدمن / المريض / الطبيب / الممرض</h2>
        <label>البريد الإلكتروني<input name="email" type="email" autocomplete="username" required></label>
        <label>كلمة المرور<input name="password" type="password" autocomplete="current-password" required></label>
        <button>دخول</button>
    </form>
    <form id="family-form" class="card">
        <h2>Add Family — دخول العائلة</h2>
        <p class="muted">نفس النموذج لأول انضمام وللدخول مرة ثانية. الكود تأخذيه من الأدمن أو من العائلة.</p>
        <label>الاسم الكامل<input name="name" maxlength="100" autocomplete="name" required></label>
        <label>صلة القرابة<select id="relationship" name="relationship" required><option value="">جاري تحميل الخيارات…</option></select></label>
        <label id="other-label" hidden>ما علاقتك بالمريض؟<input id="relationship-other" name="relationship_other" maxlength="100" disabled></label>
        <label>كود العائلة<input name="code" dir="ltr" maxlength="12" autocomplete="off" required></label>
        <button>دخول العائلة</button>
    </form>
</section>

<section id="admin" hidden>
    <div class="grid">
        <form id="user-form" class="card"><h2>1. إنشاء حساب من الأدمن</h2>
            <label>الدور<select name="role"><option value="patient">مريض</option><option value="doctor">طبيب</option><option value="nurse">ممرض</option></select></label>
            <label>الاسم الأول<input name="first_name" maxlength="100" required></label><label>اسم العائلة<input name="last_name" maxlength="100" required></label>
            <label>البريد<input name="email" type="email" required></label><label>كلمة المرور<input name="password" type="password" minlength="8" required></label>
            <label>تأكيد كلمة المرور<input name="password_confirmation" type="password" minlength="8" required></label><button>إنشاء الحساب</button>
        </form>
        <form id="patient-form" class="card"><h2>2. ملف المريض</h2><p class="muted">بعد إنشاء حساب مريض، اربطيه بملفه هنا. الحساب والملف عمليتان منفصلتان.</p>
            <label>حساب المريض<select name="user_id" id="patient-account" required></select></label>
            <label>رقم الملف الطبي<input name="medical_record_number" maxlength="50" required></label>
            <label>الاسم الأول<input name="first_name" required></label><label>اسم العائلة<input name="last_name" required></label>
            <label>تاريخ الميلاد<input name="date_of_birth" type="date" required></label><button>حفظ الملف</button>
        </form>
        <div class="card"><h2>3. كود العائلة</h2>
            <label>المريض<select id="code-patient" class="patient-select"></select></label>
            <button id="issue-code">توليد / تغيير الكود</button><button id="revoke-code" class="danger">إيقاف الكود</button>
            <p class="muted">تغيير الكود يوقف الكود القديم وجلسات العائلة. الكود الجديد يظهر مرة واحدة.</p>
            <p id="shared-code"></p><button id="load-family">عرض أفراد العائلة</button><div id="family-members"></div>
        </div>
        <form id="department-form" class="card"><h2>إضافة قسم</h2><label>اسم القسم<input name="name" required></label><button>إضافة</button></form>
        <form id="room-form" class="card"><h2>إضافة غرفة</h2>
            <label>القسم<select name="department_id" id="department-select" required></select></label>
            <label>رقم الغرفة<input name="room_number" required></label><label>عدد الأسرّة<input name="capacity" type="number" min="1" value="1" required></label><button>إضافة</button>
        </form>
        <form id="admission-form" class="card"><h2>تسجيل دخول للمستشفى</h2>
            <label>المريض<select name="patient_id" class="patient-select" required></select></label>
            <label>الطبيب<select name="doctor_id" id="doctor-select" required></select></label>
            <label>الغرفة<select name="room_id" id="room-select" required></select></label><button>تسجيل الدخول</button>
        </form>
    </div>
    <div class="card"><h2>الدخول والخروج وخطة الخروج</h2>
        <p class="muted">استخدمي معرّف الدخول من القائمة. الخروج يحتاج خطة معتمدة. الإلغاء متاح للدخول غير المستخدم فقط.</p>
        <label>معرّف الدخول<input id="admission-id" type="number" min="1"></label>
        <div class="actions"><button id="create-plan">إنشاء مسودة خطة خروج</button><button id="discharge" class="danger">تسجيل خروج المريض</button><button id="cancel-admission" class="danger">إلغاء الدخول</button></div>
        <label>معرّف خطة الخروج<input id="plan-id" type="number" min="1"></label>
        <div class="actions"><button id="submit-plan">إرسال للاعتماد</button><button id="approve-plan">اعتماد الخطة</button></div>
        <button id="load-admissions">عرض آخر 100 دخول</button><div id="admissions"></div>
    </div>
    <div class="card"><h2>قوائم وتقارير</h2><button id="refresh-admin">تحديث القوائم</button><button id="dashboard">إحصائيات الأدمن</button>
        <label>من<input id="date-from" type="date"></label><label>إلى<input id="date-to" type="date"></label><button id="report">عرض التقرير</button>
    </div>
</section>

<section id="patient-panel" class="card" hidden>
    <h2>حساب المريض</h2><p id="patient-name"></p><button id="my-patients">عرض ملفي</button>
    <hr><h2>العائلة ومقدّمو الرعاية</h2>
    <p>اضغطي Add Family ليدخل فرد العائلة اسمه وصلة قرابته والكود الذي استلمتِه من الأدمن.</p>
    <button id="add-family">Add Family — إضافة فرد من العائلة</button>
    <button id="refresh-my-family">تحديث أفراد العائلة</button>
    <form id="patient-add-family-form" hidden>
        <h3>بيانات فرد العائلة</h3>
        <label>الاسم الكامل<input id="patient-family-name" name="name" maxlength="100" required></label>
        <label>صلة القرابة<select id="patient-relationship" name="relationship" required></select></label>
        <label id="patient-other-label" hidden>ما علاقتك بالمريض؟<input id="patient-relationship-other" name="relationship_other" maxlength="100" disabled></label>
        <label>كود العائلة<input name="code" dir="ltr" maxlength="12" autocomplete="off" required></label>
        <p id="family-code-status"></p>
        <p class="muted">بعد التحقق ستنتقلين من حساب المريض إلى صفحة فرد العائلة المرتبط به.</p>
        <button>دخول فرد العائلة</button><button id="cancel-add-family" type="button">إلغاء</button>
    </form>
    <h3>أفراد العائلة المنضمّون</h3><div id="my-family-members" aria-live="polite">جاري التحميل…</div>
</section>
@include('partials.doctor-dashboard')
<section id="clinical-panel" class="card" hidden><h2>حساب الطبيب / الممرض</h2><button id="clinical-patients">المرضى المرتبطون بي</button><button id="clinical-admissions">الدخولات المرتبطة بي</button></section>
@include('partials.doctor-follow-up')
<section id="family-panel" class="card" hidden><h2>حساب العائلة</h2><h3 id="family-patient-name" aria-live="polite"></h3><p id="family-summary"></p>
    <div class="actions"><button data-family="">ملف المريض</button><button data-family="/appointments">المواعيد</button><button data-family="/instructions">التعليمات الظاهرة للعائلة</button><button data-family="/discharge-plans">خطة الخروج</button></div>
    <p class="muted">توزيع المهام وواجهة Caregivers نراجعها مع Feature الرعاية المنزلية. هذا التبويب لا يضيف أو يوزع مهام.</p>
</section>
<section id="patient-follow-up" class="card" hidden>
    <h2>طلبات الطبيب بعد الخروج</h2><p>القياسات تُسجّل فقط بناءً على طلب مراقبة فعّال من الطبيب.</p>
    <button id="patient-load-follow-ups">تحديث طلبات الطبيب</button><div id="patient-follow-up-list"></div><div id="patient-follow-up-pages"></div>
</section>
@include('partials.nursing-tester')
<details><summary>تفاصيل آخر استجابة API</summary><pre id="output">لا توجد طلبات بعد.</pre></details>
</main>
<script>
// Plain JavaScript only. Tokens stay in this page's memory and clear on reload.
let token = '', current = null, familyMode = false;
let relationshipLabels = {};
let patientContextId = null;
const el = id => document.getElementById(id);
function notice(text, error = false) { el('notice').textContent = text; el('notice').classList.toggle('error', error); }
async function api(path, method = 'GET', data = null) {
    const response = await fetch('/api' + path, {method, headers: {Accept:'application/json', 'Content-Type':'application/json', ...(token ? {Authorization:'Bearer ' + token} : {})}, ...(data === null ? {} : {body:JSON.stringify(data)})});
    const result = await response.json();
    // Do not show tokens or codes in the generic response panel.
    const safe = JSON.parse(JSON.stringify(result));
    delete safe.token; delete safe.code;
    el('output').textContent = JSON.stringify({status:response.status, data:safe}, null, 2);
    if (!response.ok) {
        const errors = result.errors ? Object.values(result.errors).flat().join('\n') : '';
        throw new Error('HTTP ' + response.status + ': ' + (errors || result.message || 'فشل الطلب'));
    }
    return result;
}
async function run(action) {
    const buttons = [...document.querySelectorAll('button')]; buttons.forEach(b => b.disabled = true);
    try { await action(); } catch (error) { notice(error.message, true); }
    finally { buttons.forEach(b => b.disabled = false); }
}
function form(id, action) { el(id).addEventListener('submit', event => { event.preventDefault(); const data = Object.fromEntries(new FormData(event.target)); run(() => action(data)); }); }
function button(id, action) { el(id).addEventListener('click', () => run(action)); }
function options(select, rows, label) {
    const selected = select.value; select.replaceChildren(new Option('اختاري…', ''));
    rows.forEach(row => select.add(new Option(label(row), row.id)));
    if (rows.some(row => String(row.id) === selected)) select.value = selected;
}
function requiredId(id) { const value = el(id).value; if (!value) throw new Error('اختاري / أدخلي المعرّف أولًا.'); return value; }
function session(user, family = false) {
    current = user; familyMode = family;
    ['auth','admin','patient-panel','clinical-panel','family-panel'].forEach(id => el(id).hidden = true);
    el('logout').hidden = false;
    el('session').textContent = family ? 'العائلة: ' + user.name : (user.first_name + ' — ' + user.role);
    el(family ? 'family-panel' : user.role === 'admin' ? 'admin' : user.role === 'patient' ? 'patient-panel' : 'clinical-panel').hidden = false;
    if (!family && user.role === 'doctor') el('clinical-panel').hidden = true;
    el('doctor-follow-up').hidden = true;
    el('doctor-dashboard').hidden = family || user.role !== 'doctor';
    el('patient-follow-up').hidden = !(family || user.role === 'patient');
    if (family) el('family-summary').textContent = 'أهلًا ' + user.name + ' — صلة القرابة: ' + (user.relationship_other || relationshipLabels[user.relationship] || user.relationship);
}
async function loadPatientFamily() {
    const result = await api('/portal/family');
    el('patient-name').textContent = 'المريض: ' + result.patient.first_name + ' ' + result.patient.last_name;
    patientContextId = result.patient.id;
    el('family-code-status').textContent = result.code_active ? 'كود العائلة مفعّل. أدخلي الكود الذي استلمتِه من الأدمن.' : 'كود العائلة غير مفعّل. اطلبي من الأدمن توليده أو تفعيله أولًا.';
    el('my-family-members').replaceChildren();
    result.members.forEach(member => {
        const row = document.createElement('div'); row.className = 'person';
        row.textContent = member.name + ' — ' + (member.relationship_other || relationshipLabels[member.relationship] || member.relationship);
        el('my-family-members').append(row);
    });
    if (!result.members.length) el('my-family-members').textContent = 'لم ينضم أي فرد بعد. اضغطي Add Family لإضافة أول فرد.';
}
async function refreshAdmin() {
    const patients = (await api('/patients?per_page=100')).patients.data;
    document.querySelectorAll('.patient-select').forEach(s => options(s, patients, p => p.id + ' — ' + p.first_name + ' ' + p.last_name));
    const accounts = (await api('/users?role=patient&per_page=100')).users.data;
    options(el('patient-account'), accounts, u => u.id + ' — ' + u.email);
    const doctors = (await api('/users?role=doctor&status=active&per_page=100')).users.data;
    options(el('doctor-select'), doctors, u => u.id + ' — ' + u.first_name + ' ' + u.last_name);
    options(el('department-select'), (await api('/departments?per_page=100')).departments.data, d => d.id + ' — ' + d.name);
    options(el('room-select'), (await api('/rooms?per_page=100')).rooms.data, r => r.id + ' — ' + r.room_number + ' (' + r.status + ')');
}
form('login-form', async data => { const result = await api('/login','POST',data); token = result.token; session(result.user); el('login-form').reset(); notice('تم تسجيل الدخول.'); if (current.role === 'admin') await refreshAdmin(); if (current.role === 'patient') { await loadPatientFamily(); await loadPatientFollowUps(); } await loadNursingTester(); });
async function joinFamily(data) {
    const result = await api('/family/join','POST',data);
    token = result.token; session(result.member,true); el('family-form').reset();
    el('patient-add-family-form').reset();
    const patientName = result.patient.first_name + ' ' + result.patient.last_name;
    el('family-patient-name').textContent = 'أنتِ تتابعين المريض: ' + patientName;
    notice('تم الانضمام إلى عائلة المريض ' + patientName + '.');
    await loadPatientFollowUps();
    await loadNursingTester();
}
form('family-form', joinFamily);
form('patient-add-family-form', async data => {
    if (!patientContextId) throw new Error('تعذر تحديد ملف المريض. حدّثي قسم العائلة أولًا.');
    data.patient_id = patientContextId;
    await joinFamily(data);
});
el('relationship').addEventListener('change', () => { const other = el('relationship').value === 'other'; el('other-label').hidden = !other; el('relationship-other').disabled = !other; el('relationship-other').required = other; if (!other) el('relationship-other').value = ''; });
el('patient-relationship').addEventListener('change', () => { const other = el('patient-relationship').value === 'other'; el('patient-other-label').hidden = !other; el('patient-relationship-other').disabled = !other; el('patient-relationship-other').required = other; if (!other) el('patient-relationship-other').value = ''; });
form('user-form', async data => { const result = await api('/users','POST',data); el('user-form').reset(); notice('تم إنشاء الحساب #' + result.user.id + '. لو كان مريضًا، أنشئي ملفه من الخطوة 2.'); await refreshAdmin(); });
form('patient-form', async data => { const result = await api('/patients','POST',data); notice('تم إنشاء ملف المريض #' + result.patient.id); el('patient-form').reset(); await refreshAdmin(); });
form('department-form', async data => { await api('/departments','POST',data); notice('تمت إضافة القسم.'); await refreshAdmin(); });
form('room-form', async data => { await api('/rooms','POST',data); notice('تمت إضافة الغرفة.'); await refreshAdmin(); });
form('admission-form', async data => { const result = await api('/admissions','POST',data); el('admission-id').value = result.admission.id; notice('تم تسجيل دخول المريض #' + result.admission.id); await refreshAdmin(); });
button('issue-code', async () => { if (!confirm('توليد الكود يوقف الكود السابق وجلسات العائلة. متابعة؟')) return; const result = await api('/patients/' + requiredId('code-patient') + '/family-code','POST',{}); el('shared-code').textContent = result.code; notice('شاركي هذا الكود مع العائلة. يظهر مرة واحدة فقط.'); });
button('revoke-code', async () => { if (!confirm('إيقاف الكود ودخول العائلة؟')) return; await api('/patients/' + requiredId('code-patient') + '/family-code','DELETE'); el('shared-code').textContent = ''; notice('تم إيقاف الكود.'); });
el('code-patient').addEventListener('change', () => { el('shared-code').textContent = ''; el('family-members').replaceChildren(); });
button('load-family', async () => {
    const result = await api('/patients/' + requiredId('code-patient') + '/family-members'); el('family-members').replaceChildren();
    result.members.data.forEach(member => {
        const row = document.createElement('div'); row.className = 'person';
        const text = document.createElement('span'); text.textContent = member.name + ' — ' + (member.relationship_other || member.relationship) + (member.is_active ? '' : ' (موقوف)'); row.append(text);
        if (member.is_active) { const stop = document.createElement('button'); stop.type = 'button'; stop.textContent = 'إيقاف العضو'; stop.className = 'danger'; stop.onclick = () => run(async () => { await api('/family-members/' + member.id + '/deactivate','PATCH',{}); stop.disabled = true; text.textContent += ' (موقوف)'; notice('تم إيقاف العضو.'); }); row.append(stop); }
        el('family-members').append(row);
    });
    if (!result.members.data.length) el('family-members').textContent = 'لا يوجد أعضاء بعد.';
});
button('load-admissions', async () => { const result = await api('/admissions?per_page=100'); el('admissions').replaceChildren(); result.admissions.data.forEach(a => { const row = document.createElement('div'); row.className = 'person'; row.textContent = '#' + a.id + ' — ' + (a.patient?.first_name || '') + ' — ' + a.status; const select = document.createElement('button'); select.textContent = 'اختيار'; select.onclick = () => el('admission-id').value = a.id; row.append(select); el('admissions').append(row); }); });
button('create-plan', async () => { const result = await api('/discharge-plans','POST',{admission_id:requiredId('admission-id')}); el('plan-id').value = result.discharge_plan.id; notice('تم إنشاء مسودة الخطة.'); });
button('submit-plan', async () => { await api('/discharge-plans/' + requiredId('plan-id') + '/submit','PATCH',{}); notice('تم إرسال الخطة.'); });
button('approve-plan', async () => { await api('/discharge-plans/' + requiredId('plan-id') + '/approve','PATCH',{}); notice('تم اعتماد الخطة.'); });
button('discharge', async () => { await api('/admissions/' + requiredId('admission-id') + '/discharge','PATCH',{}); notice('تم خروج المريض.'); await refreshAdmin(); });
button('cancel-admission', async () => { if (!confirm('إلغاء هذا الدخول؟')) return; await api('/admissions/' + requiredId('admission-id') + '/cancel','PATCH',{}); notice('تم إلغاء الدخول.'); await refreshAdmin(); });
button('refresh-admin', refreshAdmin); button('dashboard', () => api('/dashboard/statistics'));
button('report', () => api('/dashboard/reports?date_from=' + requiredId('date-from') + '&date_to=' + requiredId('date-to')));
button('my-patients', () => api('/portal/patients')); button('clinical-patients', () => api('/clinical/patients')); button('clinical-admissions', () => api('/clinical/admissions'));
button('add-family', async () => { await loadPatientFamily(); el('patient-add-family-form').hidden = false; el('patient-family-name').focus(); });
button('cancel-add-family', async () => { el('patient-add-family-form').hidden = true; });
button('refresh-my-family', loadPatientFamily);
document.querySelectorAll('[data-family]').forEach(b => b.onclick = () => run(() => api('/family/patients/' + current.patient_id + b.dataset.family)));
@include('partials.follow-up-code')
button('logout', async () => { await api(familyMode ? '/family/logout' : '/logout','POST',{}); location.reload(); });
run(async () => { const result = await api('/family/relationships'); ['relationship','patient-relationship'].forEach(id => { el(id).replaceChildren(new Option('اختاري صلة القرابة…','')); result.relationships.forEach(r => { relationshipLabels[r.value] = r.label_ar; el(id).add(new Option(r.label_ar + ' / ' + r.label_en,r.value)); }); }); });
</script>
@include('partials.nursing-tester-script')
@include('partials.doctor-dashboard-script')
</body></html>
