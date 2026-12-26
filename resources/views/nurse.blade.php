<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>وصال | مساحة الممرض</title>
    <style>
        @include('partials.clinical-workspace-style')
        .nurse-signed-out .workspace{margin-right:auto;margin-left:auto;max-width:1000px}
        .nurse-overview{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-bottom:20px}
        .nurse-overview .metric{margin:0}.nurse-overview strong{font-size:23px}
        #nursing-patients{display:grid;grid-template-columns:repeat(auto-fit,minmax(265px,1fr));gap:14px;margin-top:15px}
        #nurse-sidebar-patient{color:#b7d4d6;font-size:13px;margin-top:20px}
        #nurse-section-vitals form{max-width:650px}#nursing-patient-title{font-size:23px;margin-top:15px}
        #nurse-shift-summary{padding:10px 0}#nurse-shift-summary .person{border:0;padding:3px 0}
        @media(max-width:560px){.nurse-overview{grid-template-columns:1fr}.nurse-overview .metric{padding:12px}}
    </style>
</head>
<body class="nurse-signed-out">
<aside id="nurse-sidebar" hidden>
    <div class="brand">وصال <small>مساحة الممرض</small></div>
    <nav aria-label="التنقل الرئيسي"><button id="nurse-nav-patients" aria-current="page">مرضى الشفت</button><button id="nurse-nav-file" hidden>ملف المريض الحالي</button></nav>
    <div id="nurse-sidebar-patient"></div><footer>رعاية واضحة، خطوة بخطوة.<br>وصال · من المستشفى إلى المنزل</footer>
</aside>
<main class="workspace">
    <header><div><span class="eyebrow">WISAL · NURSING WORKSPACE</span><h1>مساحة الممرض</h1><small id="nurse-identity">سجّل دخولك لمتابعة مرضى شفتك.</small></div><div><span id="busy-label" hidden>جارٍ تحميل البيانات…</span><button id="nurse-workspace-refresh" class="secondary" hidden>تحديث</button><button id="nurse-logout" class="secondary" hidden>تسجيل الخروج</button></div></header>
    <p id="notice" role="status" aria-live="polite">مرضى القسم، الأدوية، الوجبات والعلامات الحيوية في مكان واحد.</p>
    <section id="nurse-login-card" class="card" style="max-width:460px;margin:70px auto">
        <span class="eyebrow">وصال</span><h2>دخول الممرض</h2><p class="muted">استخدم حسابك الذي جهزته إدارة المستشفى.</p>
        <form id="nurse-login-form"><label>البريد الإلكتروني<input name="email" type="email" dir="ltr" autocomplete="username" required></label><label>كلمة المرور<input name="password" type="password" dir="ltr" autocomplete="current-password" required></label><button>دخول إلى الداشبورد</button></form>
    </section>
    <section id="nurse-overview" class="nurse-overview" hidden>
        <div class="metric"><span>نتائج المرضى في قسمك</span><strong id="nurse-overview-patients">0</strong></div>
        <div class="metric"><span>الشفت الحالي بتوقيت عمّان</span><strong id="nurse-overview-shift">—</strong></div>
        <div class="metric"><span>الوجبات المتاحة</span><strong id="nurse-overview-meals">—</strong></div>
    </section>
    @include('partials.nurse-patient-panel')
</main>
@include('partials.clinical-shell-script', ['tokenKey' => 'wisal-nurse-token'])
<script>
@include('partials.nursing-ui-helpers')
@include('partials.nursing-care-code')
</script>
@include('partials.nurse-workspace-script')
</body></html>
