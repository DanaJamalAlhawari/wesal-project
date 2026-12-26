<section id="nursing-dashboard" class="card" hidden>
    <div id="nurse-directory">
        <h2>مرضى الشفت</h2><div id="nurse-shift-summary" class="muted"></div>
        <form id="nurse-patient-search" class="filters"><label>ابحث عن مريض<input id="nurse-search" maxlength="100" placeholder="الاسم أو رقم الملف"></label><button>بحث</button><button id="nurse-clear-search" type="button">عرض الجميع</button></form>
        <button id="refresh-nursing" type="button">تحديث المرضى والشفتات</button><div id="nursing-patients"></div><div id="nurse-patient-pages"></div>
    </div>
    <div id="nursing-details" hidden>
        <button id="nurse-back-patients" type="button" class="secondary">العودة إلى مرضى الشفت</button>
        <h3 id="nursing-patient-title"></h3><div id="nursing-patient-info" class="nursing-patient-summary"></div>
        <nav class="nurse-file-tabs" aria-label="أقسام ملف المريض"><button type="button" data-nurse-section="medication">الأدوية</button><button type="button" data-nurse-section="meals">الوجبات</button><button type="button" data-nurse-section="vitals">العلامات الحيوية والسجل</button></nav>
        <div id="nurse-section-medication">
        <h3>الأدوية</h3><p class="muted">راجعي اسم الدواء والجرعة وموعدها، ثم سجّلي إعطاءها.</p><div id="nursing-doses" class="nursing-checklist"></div><div id="nursing-dose-pages"></div>
        </div><div id="nurse-section-meals" hidden>
        <h3>وجبات اليوم</h3><div id="nursing-meal-summary" class="muted"></div><div id="nursing-meals" class="nursing-checklist"></div>
        </div><div id="nurse-section-vitals" hidden>
        <form id="nursing-vital-form">
            <h3>تسجيل علامة حيوية</h3><label>نوع القياس<select id="nursing-vital-type" name="vital_type_id" required></select></label>
            <label>تسجيل القراءة<select id="nursing-vital-round" name="nursing_round"><option value="first">الجولة الأولى بالشفت</option><option value="second">الجولة الثانية بالشفت</option><option value="extra">قراءة إضافية</option></select></label>
            <p id="nursing-round-summary" class="muted">جولتان أساسيتان لكل نوع قياس بالشفت، وقراءات إضافية بدون حد للعدد.</p>
            <label id="nursing-extra-notes-label" hidden>ملاحظات القراءة الإضافية (اختياري)<textarea id="nursing-extra-notes" name="notes" maxlength="2000" disabled></textarea></label>
            <label><span id="nursing-value-label">القراءة</span><input id="nursing-value" type="number" min="0" max="9999999.999" step="0.001" name="value" required></label>
            <label id="nursing-second-label" hidden><span id="nursing-second-title">القراءة الثانية</span><input id="nursing-second" type="number" min="0" max="9999999.999" step="0.001" name="secondary_value" disabled></label>
            <label>الوحدة<input id="nursing-unit" name="unit" maxlength="30" required></label><p id="nursing-vital-help" class="muted"></p>
            <label>وقت القياس<input id="nursing-measured-at" name="measured_at" type="datetime-local" required></label><button>تسجيل للمريض وإشعار العائلة</button>
        </form>
        <h3>القراءات المسجلة للمريض</h3><button id="nurse-refresh-vitals" type="button">تحديث القراءات</button><div id="nurse-vital-list" class="nursing-checklist"></div><div id="nurse-vital-pages"></div>
        </div>
    </div>
</section>
<style>
    .nurse-file-tabs{display:flex;flex-wrap:wrap;gap:8px;margin:18px 0}.nurse-file-tabs button{background:#edf5f4;color:#24565b;padding:10px 18px;width:auto;text-align:center}.nurse-file-tabs button[aria-current=page]{background:#087d7a;color:white}
    .nursing-patient-summary{display:flex;flex-wrap:wrap;gap:10px 24px;background:#edf5f4;border-radius:10px;padding:12px;margin-bottom:22px}
    .nursing-patient-summary .person{border:0;padding:0}
    .nursing-checklist{display:grid;grid-template-columns:repeat(auto-fit,minmax(270px,1fr));gap:14px;margin:12px 0 20px}
    .nursing-check-card{border:1px solid #d5e3e5;border-radius:12px;padding:16px;background:#fff}
    .nursing-check-header{display:flex;justify-content:space-between;align-items:start;gap:12px;margin-bottom:12px}
    .nursing-check-status{font-size:12px;background:#fff2d8;color:#79571d;border-radius:20px;padding:3px 9px;white-space:nowrap}
    .nursing-check-status[data-status=given],.nursing-check-status[data-status=eaten]{background:#e2f3e9;color:#21603c}
    .nursing-check-status[data-status=not_given],.nursing-check-status[data-status=not_eaten],.nursing-check-status[data-status=cancelled]{background:#edf0f2;color:#59686f}
    .nursing-check-card>.person{padding:4px 0;border:0}.nursing-check-action{display:flex;align-items:center;gap:9px;border-top:1px solid #e4eeee;padding-top:12px;margin-top:12px}
    .nursing-check-action input{width:19px!important;height:19px;accent-color:#087d7a}.nursing-check-note{display:block;font-size:12px;color:#58717a;margin-top:8px}
    @media(max-width:550px){.nursing-checklist{grid-template-columns:1fr}.nursing-check-header{flex-wrap:wrap}}
</style>
