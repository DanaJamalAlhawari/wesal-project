<section id="doctor-dashboard" class="card" hidden>
    <h2>مرضاي</h2>
    <form id="doctor-patient-search" class="filters"><label>بحث بالاسم أو رقم الملف<input id="doctor-search" maxlength="100" placeholder="ابحث عن مريض…"></label><button>بحث</button><button id="doctor-clear-search" type="button" class="secondary">عرض الجميع</button></form>
    <button id="doctor-refresh-dashboard" type="button">تحديث قائمة مرضاي</button>
    <h3>داخل المستشفى — <span id="doctor-hospital-count">0</span></h3>
    <div id="doctor-hospital-patients"></div><div id="doctor-hospital-pages"></div>
    <hr>
    <h3>خرجوا من المستشفى — <span id="doctor-discharged-count">0</span></h3>
    <p class="muted">الأحدث خروجًا أولًا. يظهر آخر دخول لكل مريض؛ المريض الذي أُعيد إدخاله يظهر ضمن الموجودين داخل المستشفى.</p>
    <div id="doctor-discharged-patients"></div><div id="doctor-discharged-pages"></div>
</section>
<section id="doctor-patient-file" class="card" hidden>
    <h2 id="doctor-file-title"></h2><div id="doctor-file-details"></div>
    <label id="doctor-stay-label" hidden>دخولات هذا المريض المرتبطة بك<select id="doctor-file-stay"></select></label>
    <div class="actions">
        <button id="doctor-tab-hospital" type="button">أدوية المستشفى وجرعاتها</button>
        <button id="doctor-tab-plan" type="button">خطة ما بعد الخروج</button>
        <button id="doctor-tab-readings" type="button">العلامات الحيوية والقراءات</button>
        <button id="doctor-close-file" type="button">إغلاق الملف والعودة إلى مرضاي</button>
    </div>
</section>
<section id="doctor-readings-panel" class="card" hidden>
    <h2>العلامات الحيوية والقراءات</h2>
    <h3>العلامات الحيوية المسجلة داخل المستشفى</h3>
    <div id="doctor-hospital-vitals"></div><div id="doctor-vital-pages"></div>
    <h3>قراءات متابعة المريض بعد الخروج</h3>
    <p class="muted">اختاري طلب القياس لعرض قراءات المريض والعائلة وأسماء من سجّلوها وأوقاتها.</p>
    <button id="doctor-refresh-readings" type="button">تحديث قراءات المتابعة</button>
    <div id="doctor-patient-readings"></div><div id="doctor-readings-pages"></div>
</section>
