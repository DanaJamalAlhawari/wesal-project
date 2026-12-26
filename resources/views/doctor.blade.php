<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>وصال | مساحة الطبيب</title>
    <style>
        :root{--ink:#163c45;--muted:#647c83;--teal:#087e7b;--line:#dce7e8;--paper:#fff;--bg:#f3f7f7}
        *{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:15px/1.8 Tahoma,Arial,sans-serif}button,input,select,textarea{font:inherit}button,a,input,select,textarea{border-radius:9px}button{cursor:pointer;background:var(--teal);color:white;border:1px solid transparent;padding:9px 16px;margin:5px 0 5px 6px}button:hover{filter:brightness(.94)}button:disabled{opacity:.55;cursor:wait}button.secondary{background:white;color:var(--ink);border-color:var(--line)}a{color:var(--teal)}
        input,select,textarea{width:100%;padding:11px;border:1px solid #b9cdcf;background:white;color:var(--ink)}input:focus,select:focus,textarea:focus{outline:3px solid #b4e1dc;border-color:var(--teal)}textarea{min-height:90px}input[type=checkbox]{width:auto}label{display:block;margin:12px 0}label>span,legend{font-weight:bold}small,.muted{display:block;color:var(--muted);font-size:13px}fieldset{border:1px solid var(--line);border-radius:12px;padding:16px}.card{background:white;border:1px solid var(--line);border-radius:16px;padding:24px;margin-bottom:20px}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:20px}h1,h2,h3,p{margin-top:0}h1{font-size:27px;line-height:1.5}h2{font-size:21px}h3{font-size:17px;margin-top:22px}hr{border:0;border-top:1px solid var(--line);margin:24px 0}.person{padding:15px 0;border-bottom:1px solid var(--line)}.person .person{border:0;padding:3px 0}.actions{display:flex;gap:6px;flex-wrap:wrap}.danger{background:#a43b3b}[hidden]{display:none!important}
        aside{position:fixed;right:0;top:0;bottom:0;width:235px;background:#123e47;color:white;padding:30px 20px;display:flex;flex-direction:column;z-index:5}.brand{font-size:28px;font-weight:bold;letter-spacing:1px}.brand small{color:#bad6d8;font-weight:normal;letter-spacing:0}nav{margin-top:42px;display:grid;gap:8px}nav button{width:100%;text-align:right;background:transparent;color:#d8e8e9;margin:0;padding:12px}nav button[aria-current=page]{background:#28545b;color:white;border-color:#568183}aside footer{margin-top:auto;color:#b7d4d6;font-size:12px}.workspace{margin-right:235px;max-width:1550px;padding:30px 38px}header{display:flex;justify-content:space-between;gap:20px;align-items:center;margin-bottom:22px}.eyebrow{color:var(--teal);font-size:12px;font-weight:bold;letter-spacing:1px}.metric-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;margin:22px 0}.metric{background:white;border:1px solid var(--line);border-radius:14px;padding:20px;text-align:right}.metric strong{display:block;font-size:31px;line-height:1.5;color:var(--ink)}.metric span{color:var(--muted);font-size:13px}.hero{background:#e6f2f0;border:1px solid #c9e3df;border-radius:18px;padding:26px}.hero p{margin:6px 0 0;max-width:750px}.filters{display:flex;flex-wrap:wrap;gap:12px;align-items:end;margin-bottom:22px}.filters label{flex:1;min-width:150px;margin:0}.filters button{margin:0}.row-head{display:flex;justify-content:space-between;gap:12px;align-items:center}.badge{display:inline-block;border-radius:30px;padding:3px 11px;background:#e5f2ef;color:#236b60;font-size:12px}.warning{background:#fff4dc;color:#8b5c14}#notice{white-space:pre-wrap;border-radius:12px;padding:13px 18px;background:#e3f1ed;margin-bottom:20px}#notice.error{background:#ffebeb;color:#922f35}#login-card{max-width:460px;margin:80px auto}.login-brand{color:var(--teal);font-size:30px;font-weight:bold}#doctor-file-details{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:10px}.reading-list{background:#f3f8f7;border-radius:12px;padding:15px}#doctor-patient-file{border-top:4px solid var(--teal)}#busy-label{color:var(--teal)}
        @media(max-width:950px){aside{position:static;width:auto;padding:16px}aside nav{display:flex;flex-wrap:wrap;margin-top:16px;gap:4px}nav button{width:auto;font-size:13px}aside footer{display:none}.workspace{margin:0;padding:20px}.metric-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.brand small{display:inline;margin-right:10px}}
        @media(max-width:560px){.workspace{padding:14px}.card{padding:17px}header{align-items:start;flex-direction:column;gap:4px}h1{font-size:23px}.metric-grid{gap:10px}.metric{padding:15px}.row-head{display:block}.filters{display:block}.filters label{margin:10px 0}.filters button{margin-top:10px}}
        @media print{aside,button,nav,#notice,.filters{display:none!important}.workspace{margin:0;padding:0}.card{break-inside:avoid}}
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
