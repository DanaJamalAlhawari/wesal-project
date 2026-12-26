<section id="admin-roster" class="card" hidden>
    <h2>الأدمن — جدول شفتات التمريض</h2>
    <p>الممرض يرى المرضى الموجودين في قسمه أثناء وقت الشفت، بدون تعيين كل مريض يدويًا.</p>
    <form id="shift-form" class="grid">
        <label>الممرض<select id="shift-nurse" name="nurse_id" required></select></label>
        <label>القسم<select id="shift-department" name="department_id" required></select></label>
        <label>بداية الشفت<input type="datetime-local" name="starts_at" required></label>
        <label>نهاية الشفت<input type="datetime-local" name="ends_at" required></label><div><button>حفظ الشفت</button></div>
    </form>
    <hr><form id="shift-import-form"><label>رفع جدول أسبوعي CSV أو XLSX<input name="file" type="file" accept=".csv,.xlsx" required></label><button>استيراد الجدول</button></form>
    <p class="muted">القالب: nurse_email, department_id, starts_at, ends_at. XLSX: أول ورقة، أربع أعمدة، قيم بدون صيغ. للتواريخ النصية اكتبي المنطقة الزمنية، مثل 2026-12-28T08:00:00+03:00. تاريخ Excel الرقمي يُفسّر بتوقيت السيرفر UTC.</p>
    <button id="download-shift-template">تحميل قالب CSV يفتح في Excel</button><button id="refresh-shifts">تحديث الشفتات</button><div id="shift-list"></div>
</section>
<section id="doctor-hospital-doses" class="card" hidden>
    <h2>الطبيب — أدوية المريض داخل المستشفى</h2>
    <h3 id="medication-editor-title">إضافة دواء جديد</h3>
    <button id="cancel-medication-edit" type="button" hidden>إلغاء التعديل وإضافة دواء جديد</button>
    <form id="hospital-dose-form">
        <label>دخول المريض<select name="admission_id" id="hospital-dose-admission" required></select></label>
        <label>اسم الدواء<input name="medication_name" maxlength="200" required></label>
        <label>نوع الدواء<select id="medication-form-type" name="form_type" required><option value="">اختاري نوع الدواء…</option></select></label>
        <div class="grid">
            <label id="order-quantity-label" hidden><span id="order-quantity-title">الكمية في كل مرة</span><input id="order-quantity" name="quantity_per_dose" type="number" min="0.001" max="9999999.999" step="0.001" disabled></label>
            <label id="order-unit-label" hidden>وحدة الجرعة<select id="order-dose-unit" name="dose_unit" disabled></select></label>
            <label id="order-description-label" hidden>كمية الدواء وطريقة الاستخدام في كل مرة<textarea id="order-description" name="dose_description" maxlength="500" disabled></textarea></label>
            <label id="order-site-label" hidden>موضع الاستخدام / الجهة<input id="order-site" name="application_site" maxlength="200" disabled></label>
            <label id="order-infusion-volume-label" hidden>حجم التسريب كما يكتبه الطبيب (ml)<input id="order-infusion-volume" name="infusion_volume_ml" type="number" min="0.001" max="9999999.999" step="0.001" disabled></label>
            <label id="order-infusion-duration-label" hidden>مدة التسريب كما يكتبها الطبيب (بالدقائق)<input id="order-infusion-duration" name="infusion_duration_minutes" type="number" min="1" max="999999" disabled></label>
            <label>عدد المرات يوميًا<input id="order-frequency" name="times_per_day" type="number" min="1" max="24" value="1" required></label>
            <label>تاريخ البداية<input id="order-start" name="starts_on" type="date" required></label>
            <label>تاريخ النهاية (شامل)<input id="order-end" name="ends_on" type="date" required></label>
        </div>
        <p id="medication-form-help" class="muted">اختاري النوع لعرض التفاصيل المناسبة. الطبيب يحدد الجرعة والطريقة؛ لا يحسب النظام جرعة أو معدل تسريب تلقائيًا.</p>
        <input id="order-timezone" name="timezone" type="hidden">
        <div id="order-daily-times"></div>
        <label>تعليمات الإعطاء<textarea name="instructions" maxlength="5000"></textarea></label>
        <p class="muted">اختاري الأوقات بنفسكِ؛ عدد المرات لا يحدد الفواصل تلقائيًا. سيُكرر النظام هذه الأوقات بين تاريخ البداية والنهاية. يمكن اختيار أي ساعة في اليوم المحدد؛ الحد الأقصى 90 يومًا و1000 جرعة للوصفة.</p>
        <button>معاينة الوصفة ومواعيد الجرعات</button>
    </form><h3>الأدوية المحفوظة — اختاري «تعديل الدواء» لتغيير وصفة</h3><button id="doctor-refresh-orders" type="button">تحديث الأدوية المحفوظة</button><div id="doctor-order-list"></div><div id="doctor-order-pages"></div><button id="doctor-refresh-doses">عرض جرعات المريض المختار</button><div id="doctor-dose-list"></div>
    <div id="medication-order-preview" hidden><h3>راجعي الوصفة والمواعيد قبل التأكيد</h3><p id="medication-order-summary"></p><div id="medication-order-times" style="max-height:300px;overflow:auto"></div><button id="confirm-medication-order">تثبيت الدواء</button></div>
</section>
<section id="nursing-dashboard" class="card" hidden>
    <h2>الممرض — المرضى المتابَعون حسب الشفت</h2>
    <button id="refresh-nursing">تحديث المرضى والشفتات</button><div id="nurse-shift-summary"></div><div id="nursing-patients"></div>
    <div id="nursing-details" hidden>
        <h3 id="nursing-patient-title"></h3><pre id="nursing-patient-info"></pre>
        <h3>Checklist الأدوية — كل موعد جرعة بسجل مستقل</h3><div id="nursing-doses"></div><div id="nursing-dose-pages"></div>
        <h3>Checklist وجبات اليوم</h3><div id="nursing-meals"></div>
        <form id="nursing-vital-form">
            <h3>تسجيل علامة حيوية</h3><label>نوع القياس<select id="nursing-vital-type" name="vital_type_id" required></select></label>
            <label>القراءة<input type="number" min="0" max="9999999.999" step="0.001" name="value" required></label>
            <label id="nursing-second-label" hidden>القراءة الثانية<input id="nursing-second" type="number" min="0" max="9999999.999" step="0.001" name="secondary_value" disabled></label>
            <label>الوحدة<input id="nursing-unit" name="unit" maxlength="30" required></label>
            <label>وقت القياس<input name="measured_at" type="datetime-local" required></label><button>تسجيل للمريض وإشعار العائلة</button>
        </form>
    </div>
</section>
<section id="hospital-family-timeline" class="card" hidden>
    <h2>متابعة رعاية المريض داخل المستشفى</h2><p>سجل الوجبات وإعطاء الأدوية والقياسات التي سجّلها الممرض.</p>
    <button id="refresh-hospital-history">تحديث السجل والإشعارات</button><div id="hospital-history"></div>
    <h3>الإشعارات داخل المنصة</h3><div id="hospital-notifications"></div>
</section>
