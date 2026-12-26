<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>وصال | مساحة الطبيب</title>
    <style>
@include('partials.clinical-workspace-style')
    </style>
</head>
<body>
<aside id="doctor-sidebar" hidden>
    <div class="brand">وصال <small>مساحة الطبيب</small></div>
    <nav aria-label="التنقل الرئيسي">
        <button data-workspace-view="overview">نظرة عامة</button><button data-workspace-view="patients">مرضاي</button>
        <button data-workspace-view="appointments">مواعيد العيادات</button><button data-workspace-view="requests">طلبات ما بعد الخروج</button>
        <button data-workspace-view="readings">أحدث القراءات</button>
    </nav>
    <footer>الرعاية تبدأ بالمعلومة الواضحة.<br>وصال · من المستشفى إلى المنزل</footer>
</aside>
<main class="workspace">
    <header><div><span class="eyebrow">WISAL · DOCTOR WORKSPACE</span><h1 id="workspace-title">أهلًا بك في مساحة الطبيب</h1><small id="doctor-identity">سجّل دخولك لمتابعة مرضاك.</small></div><div><span id="busy-label" hidden>جارٍ تحميل البيانات…</span><button id="workspace-refresh" class="secondary" hidden>تحديث البيانات</button><button id="doctor-logout" class="secondary" hidden>تسجيل الخروج</button></div></header>
    <p id="notice" role="status" aria-live="polite">مساحة تجمع مرضاك ومواعيدهم وخطط الرعاية وقراءات المتابعة.</p>
    <section id="login-card" class="card"><div class="login-brand">وصال</div><h2>دخول الطبيب</h2><p class="muted">ادخل بالحساب الذي جهزته إدارة المستشفى.</p>
        <form id="doctor-login-form"><label>البريد الإلكتروني<input name="email" type="email" autocomplete="username" required dir="ltr"></label><label>كلمة المرور<input name="password" type="password" autocomplete="current-password" required dir="ltr"></label><button>دخول إلى الداشبورد</button></form>
    </section>
    <section id="workspace-overview" hidden>
        <div class="hero"><span class="eyebrow">يومك أوضح</span><h2>كل ما تحتاج لمتابعة مرضاك، في مكان واحد</h2><p>ابدأ بالموجودين داخل المستشفى، راجع المواعيد والجرعات المعلّقة، وتابع ما سجّله المرضى والعائلة بعد الخروج.</p><small id="workspace-updated"></small></div>
        <div id="workspace-metrics" class="metric-grid"></div>
        <div class="grid"><section class="card"><h2>جرعات حان موعدها ولم تُسجّل</h2><small>حالة التسجيل داخل المنصة؛ يعرض أول 8 جرعات معلّقة.</small><div id="workspace-due"></div></section><section class="card"><h2>مواعيد العيادات القادمة</h2><small>أقرب 8 مواعيد نشطة مسجلة في خطة ما بعد الخروج.</small><div id="workspace-next"></div></section></div>
    </section>
    <section id="workspace-queue" class="card" hidden>
        <h2 id="workspace-queue-title"></h2>
        <form id="workspace-filters" class="filters">
            <label>المريض<input id="queue-search" maxlength="100" placeholder="الاسم أو رقم الملف"></label>
            <label id="queue-type-label">نوع الطلب<select id="queue-type"><option value="">كل الأنواع</option><option value="medication">دواء</option><option value="clinic">عيادة</option><option value="lab">تحليل</option><option value="imaging">صورة</option><option value="monitoring">علامات حيوية</option></select></label>
            <label id="queue-status-label">الحالة<select id="queue-status"></select></label>
            <label id="queue-source-label" hidden>مصدر القراءات<select id="queue-source"><option value="home">بعد الخروج — المريض والعائلة</option><option value="hospital">داخل المستشفى</option></select></label>
            <label id="queue-from-label">من تاريخ<input id="queue-from" type="date"></label><label id="queue-to-label">إلى تاريخ<input id="queue-to" type="date"></label>
            <button>عرض النتائج</button><button id="queue-clear" type="button" class="secondary">مسح الفلاتر</button>
        </form>
        <small id="queue-count"></small><div id="workspace-items"></div><div id="workspace-pages"></div>
    </section>
    @include('partials.doctor-dashboard')
    @include('partials.doctor-follow-up')
    @include('partials.nursing-tester')
</main>
@include('partials.doctor-shell-script')
<script>@include('partials.follow-up-code')</script>
@include('partials.nursing-tester-script')
@include('partials.doctor-dashboard-script')
@include('partials.doctor-workspace-script')
</body></html>
