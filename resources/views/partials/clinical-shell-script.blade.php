<script>
let token = sessionStorage.getItem('{{ $tokenKey }}') || '', current = null, familyMode = false, workspaceBusy = false;
const el = id => document.getElementById(id);
function notice(text,error = false) { el('notice').textContent = text; el('notice').classList.toggle('error',error); }
async function api(path,method = 'GET',data = null) {
    const response = await fetch('/api' + path,{method,headers:{Accept:'application/json','Content-Type':'application/json',...(token ? {Authorization:'Bearer '+token} : {})},...(data === null ? {} : {body:JSON.stringify(data)})});
    const result = await response.json();
    if (!response.ok) {
        if (response.status === 401 && current) { sessionStorage.removeItem('{{ $tokenKey }}'); location.reload(); }
        const error = new Error(Object.values(result.errors || {}).flat().join('\n') || result.message || 'تعذر إكمال الطلب.'); error.status = response.status; throw error;
    }
    return result;
}
async function run(action) {
    if (workspaceBusy) return;
    workspaceBusy = true; el('busy-label').hidden = false;
    const buttons = [...document.querySelectorAll('button')].map(button => [button,button.disabled]);
    buttons.forEach(([button]) => button.disabled = true);
    try { await action(); } catch(error) { notice(error.message,true); }
    finally { buttons.forEach(([button,disabled]) => button.disabled = disabled); el('busy-label').hidden = true; workspaceBusy = false; }
}
function button(id,action) { if (el(id)) el(id).addEventListener('click',() => run(action)); }
function form(id,action) { if (el(id)) el(id).addEventListener('submit',event => { event.preventDefault(); const data = Object.fromEntries(new FormData(event.target)); run(() => action(data)); }); }
function options(select,rows,label) { const previous = select.value; select.replaceChildren(new Option('اختاري…','')); rows.forEach(row => select.add(new Option(label(row),row.id))); if(rows.some(row => String(row.id) === previous)) select.value = previous; }
function requiredId(id) { if (!el(id).value) throw new Error('اختاري المريض أولًا.'); return el(id).value; }
</script>
