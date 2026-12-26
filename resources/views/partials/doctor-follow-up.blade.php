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