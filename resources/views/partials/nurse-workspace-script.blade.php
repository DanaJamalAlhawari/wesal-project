<script>
function updateNurseOverview(result) {
    const active = result.shifts.length > 0, context = result.meal_context;
    el('nurse-overview-patients').textContent = result.admissions.total;
    el('nurse-overview-shift').textContent = active ? context.code + ' — ' + context.label : 'لا يوجد شفت فعّال';
    el('nurse-overview-meals').textContent = active ? context.allowed_meals.map(meal => mealNames[meal]).join(' و') || 'بدون وجبة رئيسية' : '—';
}
function updateNurseNavigation() {
    const open = !!selectedNursingAdmission;
    el('nurse-nav-file').hidden = !open;
    el('nurse-nav-patients').setAttribute('aria-current',open ? 'false' : 'page');
    el('nurse-nav-file').setAttribute('aria-current',open ? 'page' : 'false');
    el('nurse-sidebar-patient').textContent = open ? el('nursing-patient-title').textContent : '';
}
async function enterNurseWorkspace(user) {
    if (user.role !== 'nurse') { await api('/logout','POST'); token=''; sessionStorage.removeItem('wisal-nurse-token'); throw new Error('هذه الصفحة مخصصة لحساب الممرض.'); }
    current=user; sessionStorage.setItem('wisal-nurse-token',token);
    document.body.classList.remove('nurse-signed-out');
    el('nurse-login-card').hidden=true; el('nurse-sidebar').hidden=false; el('nurse-overview').hidden=false;
    el('nurse-workspace-refresh').hidden=false; el('nurse-logout').hidden=false; el('nursing-dashboard').hidden=false;
    el('nurse-identity').textContent=[user.first_name,user.last_name].filter(Boolean).join(' ');
    nursingVitalTypes=(await api('/vital-types')).vital_types;
    options(el('nursing-vital-type'),nursingVitalTypes,type=>type.label_ar); updateNursingVital();
    returnToNursePatients(); await loadNursingPatients();
    notice('أهلًا بك. افتح ملف المريض لتسجيل الرعاية ومراجعة القراءات.');
}
form('nurse-login-form',async data=>{const result=await api('/login','POST',data);token=result.token;el('nurse-login-form').reset();await enterNurseWorkspace(result.user);});
button('nurse-nav-patients',async()=>{returnToNursePatients();await loadNursingPatients();window.scrollTo({top:0,behavior:'smooth'});});
button('nurse-nav-file',async()=>{if(selectedNursingAdmission)el('nursing-details').scrollIntoView({behavior:'smooth'});});
button('nurse-workspace-refresh',async()=>{if(selectedNursingAdmission)await loadNursingDetails(selectedNursingAdmission);else await loadNursingPatients();notice('تم تحديث البيانات.');});
button('nurse-logout',async()=>{await api('/logout','POST');sessionStorage.removeItem('wisal-nurse-token');location.reload();});
if(token)run(async()=>{
    try{await enterNurseWorkspace((await api('/profile')).user);}
    catch(error){token='';current=null;sessionStorage.removeItem('wisal-nurse-token');el('nurse-login-card').hidden=false;notice('سجّل دخولك من جديد. '+error.message,true);}
});
</script>
