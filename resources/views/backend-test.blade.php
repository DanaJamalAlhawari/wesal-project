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
<section id="doctor-follow-up" class="card" hidden>
    <h2>الطبيب — خطة ما بعد الخروج</h2>
    <p>الطلبات هنا للرعاية بعد الخروج، وليست أوامر أدوية المستشفى.</p>
    <h3 id="follow-up-editor-title">إضافة طلب جديد</h3><button id="cancel-follow-up-edit" type="button" hidden>إلغاء التعديل وإضافة طلب جديد</button>
    <form id="follow-up-form">
        <label>دخول المريض<select id="follow-up-admission" name="admission_id" required></select></label>
        <label>نوع الطلب<select id="follow-up-type" name="type"><option value="monitoring">مراقبة علامة حيوية</option><option value="medication">دواء بعد الخروج</option><option value="clinic">موعد عيادة</option><option value="lab">تحليل</option><option value="imaging">صورة طبية</option></select></label>
        <label><span id="follow-up-title-label">عنوان متابعة العلامات الحيوية</span><input id="follow-up-title" name="title" required maxlength="200"></label>
        <label data-follow-up-type="medication" hidden>الجرعة في كل مرة<input name="dosage" maxlength="100" disabled data-required></label>
        <label data-follow-up-type="medication monitoring"><span id="follow-up-frequency-label">تكرار تسجيل القياس</span><input name="frequency" maxlength="200" data-required></label>
        <label data-follow-up-type="medication" hidden>مدة استخدام الدواء (إن حددها الطبيب)<input name="medication_duration" maxlength="200" disabled placeholder="مدة العلاج كما يكتبها الطبيب"></label>
        <label data-follow-up-type="monitoring">نوع العلامة الحيوية<select name="vital_type_id" id="follow-up-vital" data-required></select></label>
        <label data-follow-up-type="monitoring">وحدة القياس<input id="follow-up-unit" name="unit" maxlength="30" data-required placeholder="الوحدة التي يحددها الطبيب"></label>
        <label data-follow-up-type="imaging" hidden>الجزء المطلوب تصويره<input name="body_site" maxlength="200" disabled data-required></label>
        <label data-follow-up-type="clinic" hidden><span id="follow-up-schedule-label">الموعد</span><input id="follow-up-scheduled" name="scheduled_at" type="datetime-local" step="1" disabled><small>اختاري اليوم أو تاريخًا لاحقًا لموعد العيادة.</small></label>
        <label data-follow-up-type="lab imaging" hidden>تعليمات التحضير (إن وجدت)<textarea name="preparation" maxlength="2000" disabled placeholder="اكتبي التحضير الذي تطلبينه لهذا الفحص"></textarea></label>
        <fieldset data-follow-up-type="monitoring"><legend>مدة متابعة العلامات الحيوية</legend>
            <label>تاريخ بداية المتابعة<input id="follow-up-start" name="starts_on" type="date" data-required></label>
            <label>تاريخ نهاية المتابعة<input id="follow-up-end" name="ends_on" type="date" data-required></label>
            <p id="follow-up-duration" class="muted">حددي البداية والنهاية لحساب مدة المتابعة.</p>
        </fieldset>
        <label><span id="follow-up-instructions-label">تعليمات القياس والتسجيل للعائلة</span><textarea id="follow-up-instructions" name="instructions" required maxlength="5000"></textarea></label>
        <button id="save-follow-up">حفظ طلب العلامات الحيوية</button>
    </form>
    <button id="doctor-load-follow-ups">تحديث الطلبات والقراءات</button><div id="doctor-follow-up-list"></div><div id="doctor-follow-up-pages"></div>
</section>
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
button('logout', async () => { await api(familyMode ? '/family/logout' : '/logout','POST',{}); location.reload(); });
run(async () => { const result = await api('/family/relationships'); ['relationship','patient-relationship'].forEach(id => { el(id).replaceChildren(new Option('اختاري صلة القرابة…','')); result.relationships.forEach(r => { relationshipLabels[r.value] = r.label_ar; el(id).add(new Option(r.label_ar + ' / ' + r.label_en,r.value)); }); }); });
</script>
@include('partials.nursing-tester-script')
@include('partials.doctor-dashboard-script')
</body></html>
