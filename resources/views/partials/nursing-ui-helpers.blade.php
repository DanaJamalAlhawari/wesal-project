let selectedNursingAdmission = null, nursingVitalTypes = [];
const mealNames = {breakfast:'الفطور', lunch:'الغداء', dinner:'العشاء'};
function textRow(parent, text) { const row = document.createElement('div'); row.className = 'person'; row.textContent = text; parent.append(row); return row; }
function actionButton(parent, label, action) { const b = document.createElement('button'); b.type = 'button'; b.textContent = label; b.onclick = () => run(action); parent.append(b); return b; }
function displayTime(value) { return value ? new Date(value).toLocaleString('ar-JO') : ''; }
