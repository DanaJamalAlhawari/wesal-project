// Generates an importable Postman collection. Uses fake records only.
const fs = require('node:fs');
const path = require('node:path');
const items = [];
function add(name, method, url, role, body, code = 200, after = '') {
  items.push({name, request:{method, header:[{key:'Accept',value:'application/json'},
    ...(body ? [{key:'Content-Type',value:'application/json'}] : [])],
    auth: role ? {type:'bearer',bearer:[{key:'token',value:`{{${role}_token}}`,type:'string'}]} : {type:'noauth'},
    url:'{{base_url}}'+url,
    ...(body ? {body:{mode:'raw',raw:JSON.stringify(body),options:{raw:{language:'json'}}}} : {})},
    event:[{listen:'test',script:{type:'text/javascript',exec:[
      `pm.test(${JSON.stringify(name)}, () => pm.response.to.have.status(${code}));`,
      "pm.test('No internal error details', () => { const j = pm.response.json(); ['trace','file','exception'].forEach(k => pm.expect(j).not.to.have.property(k)); });",
      'if (pm.response.code < 300) {', after, '}',
    ]}}]});
}
const save = (key, expr) => `pm.collectionVariables.set('${key}', ${expr});`;
const now = new Date();
const variables = {base_url:'http://127.0.0.1:8000/api',admin_email:'admin@wisal.test',admin_password:'',
  run:Date.now().toString(),test_password:'WisalTest@123',now:now.toISOString(),
  tomorrow:new Date(+now+86400000).toISOString(),today:now.toISOString().slice(0,10)};
add('Unauthenticated dashboard denied','GET','/dashboard',null,null,401);
add('Admin login','POST','/login',null,{email:'{{admin_email}}',password:'{{admin_password}}'},200,save('admin_token','pm.response.json().token'));
for (const role of ['doctor','nurse','patient','caregiver']) {
  add('Create fake '+role,'POST','/users','admin',{first_name:'Postman',last_name:'Test {{run}}',email:role+'.{{run}}@example.test',password:'{{test_password}}',password_confirmation:'{{test_password}}',role},201,save(role+'_id','pm.response.json().user.id'));
  add(role+' login','POST','/login',null,{email:role+'.{{run}}@example.test',password:'{{test_password}}'},200,save(role+'_token','pm.response.json().token'));
}
add('Create department','POST','/departments','admin',{name:'Postman Test {{run}}'},201,save('department_id','pm.response.json().department.id'));
add('Create room','POST','/rooms','admin',{department_id:'{{department_id}}',room_number:'PM-{{run}}',capacity:1},201,save('room_id','pm.response.json().room.id'));
add('Create nurse department shift','POST','/nurse-shifts','admin',{nurse_id:'{{nurse_id}}',department_id:'{{department_id}}',starts_at:'{{now}}',ends_at:'{{tomorrow}}'},201);
add('Create patient profile','POST','/patients','admin',{user_id:'{{patient_id}}',medical_record_number:'PM-{{run}}',first_name:'Fake',last_name:'Postman',date_of_birth:'2000-01-01'},201,save('profile_id','pm.response.json().patient.id'));
add('Create unrelated patient','POST','/patients','admin',{medical_record_number:'OTHER-{{run}}',first_name:'Other',last_name:'Fake',date_of_birth:'2000-01-01'},201,save('other_id','pm.response.json().patient.id'));
add('Admit patient','POST','/admissions','admin',{patient_id:'{{profile_id}}',doctor_id:'{{doctor_id}}',room_id:'{{room_id}}'},201,save('admission_id','pm.response.json().admission.id'));
add('Issue shared family code','POST','/patients/{{profile_id}}/family-code','admin',{},200,save('shared_family_code','pm.response.json().code'));
add('Family joins using name and shared code','POST','/family/join',null,{name:'Postman Family {{run}}',relationship:'sister',code:'{{shared_family_code}}',patient_id:'{{profile_id}}'},200,save('family_token','pm.response.json().token'));
add('Duplicate admission blocked','POST','/admissions','admin',{patient_id:'{{profile_id}}',doctor_id:'{{doctor_id}}',room_id:'{{room_id}}'},409);
add('Discharge without plan blocked','PATCH','/admissions/{{admission_id}}/discharge','admin',{},409);
add('Doctor sees own patient','GET','/clinical/patients','doctor');
add('Create appointment','POST','/appointments','admin',{patient_id:'{{profile_id}}',doctor_id:'{{doctor_id}}',admission_id:'{{admission_id}}',appointment_type:'Test follow-up',title:'Synthetic appointment',scheduled_at:'{{tomorrow}}'},201,save('appointment_id','pm.response.json().appointment.id'));
add('Doctor sees appointments','GET','/clinical/appointments','doctor');
add('Doctor completes appointment','PATCH','/clinical/appointments/{{appointment_id}}/complete','doctor',{notes:'Synthetic test only'});
add('Repeat appointment completion blocked','PATCH','/clinical/appointments/{{appointment_id}}/complete','doctor',{},409);
add('Doctor cannot see unrelated patient','GET','/clinical/patients/{{other_id}}','doctor',null,403);
add('Patient cannot access Admin dashboard','GET','/dashboard','patient',null,403);
add('Patient cannot see unrelated patient','GET','/portal/patients/{{other_id}}','patient',null,403);
add('Create doctor instruction','POST','/clinical-instructions','doctor',{admission_id:'{{admission_id}}',title:'Postman sample instruction',description:'Synthetic test only',visible_to_patient:true,visible_to_family:true},201,save('instruction_id','pm.response.json().instruction.id'));
add('Doctor schedules hospital dose','POST','/clinical/hospital-doses','doctor',{admission_id:'{{admission_id}}',medication_name:'TEST ONLY',dosage:'Synthetic dose',times:['{{dose_due}}']},201,save('dose_id','pm.response.json().doses[0].id'));
items.at(-1).event.push({listen:'prerequest',script:{type:'text/javascript',exec:["pm.variables.set('dose_due', new Date(Date.now()+1000).toISOString());"]}});
add('Assign nursing task','POST','/care-tasks','admin',{admission_id:'{{admission_id}}',clinical_instruction_id:'{{instruction_id}}',assigned_nurse_id:'{{nurse_id}}',title:'Postman sample task',scheduled_at:'{{tomorrow}}'},201,save('task_id','pm.response.json().task.id'));
add('Nurse sees assigned patients','GET','/clinical/patients','nurse');
add('Nurse starts task','PATCH','/care-tasks/{{task_id}}/start','nurse',{});
add('Vital catalog','GET','/vital-types','nurse',null,200,save('bp_id',"pm.response.json().vital_types.find(t => t.code === 'blood_pressure').id"));
add('BP missing second value rejected','POST','/vital-signs','nurse',{admission_id:'{{admission_id}}',vital_type_id:'{{bp_id}}',value:120,measured_at:'{{now}}'},422);
add('Record synthetic BP','POST','/vital-signs','nurse',{admission_id:'{{admission_id}}',care_task_id:'{{task_id}}',vital_type_id:'{{bp_id}}',value:120,secondary_value:80,unit:'mmHg',measured_at:'{{now}}'},201,save('vital_id','pm.response.json().vital_sign.id'));
add('Nurse checks doctor dose','PATCH','/nursing/doses/{{dose_id}}/check','nurse',{status:'given'});
items.at(-1).event.push({listen:'prerequest',script:{type:'text/javascript',exec:['setTimeout(() => {}, 1500);']}});
add('Duplicate dose check blocked','PATCH','/nursing/doses/{{dose_id}}/check','nurse',{status:'given'},409);
add('Nurse checks breakfast','POST','/nursing/admissions/{{admission_id}}/meals','nurse',{meal:'breakfast',status:'eaten'},201);
add('Family receives in-app care notifications','GET','/family/notifications','family',null,200,"pm.test('Family notifications delivered',()=>pm.expect(pm.response.json().notifications.total).to.be.at.least(3));");
add('Family sees hospital care history','GET','/family/hospital-history','family');
add('Legacy nurse free-entry medication is blocked','POST','/medication-records','nurse',{admission_id:'{{admission_id}}'},403);
add('Admin legacy medication import','POST','/medication-records','admin',{admission_id:'{{admission_id}}',care_task_id:'{{task_id}}',clinical_instruction_id:'{{instruction_id}}',medication_name:'TEST ONLY',dosage:1,dosage_unit:'test-unit',administered_at:'{{now}}'},201);
add('Doctor reads medication history','GET','/medication-records?admission_id={{admission_id}}','doctor');
add('Medication overflow rejected','POST','/medication-records','admin',{admission_id:'{{admission_id}}',clinical_instruction_id:'{{instruction_id}}',medication_name:'TEST ONLY',dosage:100000000,dosage_unit:'test-unit',administered_at:'{{now}}'},422);
add('Future vital rejected','POST','/vital-signs','nurse',{admission_id:'{{admission_id}}',vital_type_id:'{{bp_id}}',value:120,secondary_value:80,unit:'mmHg',measured_at:'{{tomorrow}}'},422);
add('Complete nurse task','PATCH','/care-tasks/{{task_id}}/complete','nurse',{completion_notes:'Test complete'});
add('Repeat completion blocked','PATCH','/care-tasks/{{task_id}}/complete','nurse',{},409);
add('Create manual alert','POST','/clinical-alerts','doctor',{admission_id:'{{admission_id}}',vital_sign_id:'{{vital_id}}',alert_code:'postman_test',title:'Synthetic review request',severity:'low'},201,save('alert_id','pm.response.json().clinical_alert.id'));
add('Nurse acknowledges alert','PATCH','/clinical-alerts/{{alert_id}}/acknowledge','nurse',{});
add('Doctor resolves alert','PATCH','/clinical-alerts/{{alert_id}}/resolve','doctor',{resolution_notes:'Synthetic test resolved'});
add('Link basic caregiver','POST','/patient-caregivers','admin',{patient_id:'{{profile_id}}',caregiver_id:'{{caregiver_id}}',relationship:'Test relative',access_level:'basic',can_invite_members:true},201,save('link_id','pm.response.json().patient_caregiver.id'));
add('Basic sees profile','GET','/portal/patients/{{profile_id}}','caregiver');
add('Basic cannot see appointments','GET','/portal/patients/{{profile_id}}/appointments','caregiver',null,403);
add('Grant limited','PATCH','/patient-caregivers/{{link_id}}','admin',{access_level:'limited'});
add('Limited sees appointments','GET','/portal/patients/{{profile_id}}/appointments','caregiver');
add('Limited cannot see vitals','GET','/portal/patients/{{profile_id}}/vital-signs','caregiver',null,403);
add('Grant full','PATCH','/patient-caregivers/{{link_id}}','admin',{access_level:'full'});
for (const section of ['instructions','vital-signs','medication-records']) add('Full sees '+section,'GET','/portal/patients/{{profile_id}}/'+section,'caregiver');
add('First caregiver creates invitation','POST','/patients/{{profile_id}}/caregiver-invitations','caregiver',{email:'invite.{{run}}@example.test',relationship:'Test member',access_level:'limited'},201,save('invite_token',"pm.response.json().invitation_url.split('/').slice(-2)[0]"));
add('Accept caregiver invitation','POST','/caregiver-invitations/{{invite_token}}/accept',null,{first_name:'Invited',last_name:'Test',password:'{{test_password}}',password_confirmation:'{{test_password}}'},201,"pm.test('Invited member cannot invite',()=>pm.expect(pm.response.json().patient_caregiver.can_invite_members).to.eql(false));");
add('Invitation reuse blocked','POST','/caregiver-invitations/{{invite_token}}/accept',null,{password:'{{test_password}}'},404);
add('Create discharge plan','POST','/discharge-plans','doctor',{admission_id:'{{admission_id}}',discharge_instructions:'Synthetic guidance',home_care_instructions:'Test only'},201,save('plan_id','pm.response.json().discharge_plan.id'));
add('Submit plan','PATCH','/discharge-plans/{{plan_id}}/submit','doctor',{});
add('Approve plan','PATCH','/discharge-plans/{{plan_id}}/approve','doctor',{});
add('Edit requires approval again','PATCH','/discharge-plans/{{plan_id}}','doctor',{follow_up_notes:'Updated test guidance'},200,"pm.test('Approval cleared',()=>pm.expect(pm.response.json().discharge_plan.status).to.eql('pending_approval'));");
add('Unapproved discharge blocked','PATCH','/admissions/{{admission_id}}/discharge','admin',{},409);
add('Reapprove plan','PATCH','/discharge-plans/{{plan_id}}/approve','doctor',{});
add('Discharge patient','PATCH','/admissions/{{admission_id}}/discharge','admin',{});
add('Room released','GET','/rooms/{{room_id}}','admin',null,200,"pm.test('Bed released',()=>pm.expect(pm.response.json().available_beds).to.eql(1));");
add('No nurse access after discharge','PATCH','/care-tasks/{{task_id}}/start','nurse',{},403);
add('Create home care group','POST','/care-groups','admin',{patient_id:'{{profile_id}}',discharge_plan_id:'{{plan_id}}',name:'Postman home {{run}}'},201,save('group_id','pm.response.json().care_group.id'));
add('Caregiver cannot manage groups','POST','/care-groups','caregiver',{patient_id:'{{profile_id}}',name:'Forbidden'},403);
add('Add caregiver group member','POST','/care-group-members','admin',{care_group_id:'{{group_id}}',user_id:'{{caregiver_id}}'},201,save('member_id','pm.response.json().care_group_member.id'));
add('Assign home care task','POST','/home-care-tasks','admin',{care_group_id:'{{group_id}}',assigned_member_id:'{{member_id}}',title:'Synthetic home task',scheduled_at:'{{tomorrow}}'},201,save('home_id','pm.response.json().home_care_task.id'));
add('Caregiver sees own task','GET','/my/home-care-tasks','caregiver');
add('Caregiver starts home task','PATCH','/my/home-care-tasks/{{home_id}}/start','caregiver',{});
add('Caregiver completes home task','PATCH','/my/home-care-tasks/{{home_id}}/complete','caregiver',{});
add('Caregiver cannot assign tasks','PATCH','/home-care-tasks/{{home_id}}/assign','caregiver',{assigned_member_id:'{{member_id}}'},403);
add('Patient reads approved plan','GET','/portal/patients/{{profile_id}}/discharge-plans','patient');
for (const role of ['admin','doctor','nurse','patient','caregiver']) add(role+' reads own notifications','GET','/my/notifications',role);
for (const route of ['dashboard','dashboard/statistics','dashboard/charts','dashboard/reports?date_from={{today}}&date_to={{today}}','dashboard/recent-activities','dashboard/operational-alerts','dashboard/staff-workload','patients/{{profile_id}}/journey']) add('Admin '+route,'GET','/'+route,'admin');
add('Report requires dates','GET','/dashboard/reports','admin',null,422);
add('Report reversed dates rejected','GET','/dashboard/reports?date_from=2026-02-01&date_to=2026-01-01','admin',null,422);
add('Revoke caregiver','DELETE','/patient-caregivers/{{link_id}}','admin');
add('Revoked access blocked','GET','/portal/patients/{{profile_id}}','caregiver',null,403);
add('Revoked task list empty','GET','/my/home-care-tasks','caregiver',null,200,"pm.test('No tasks after revocation',()=>pm.expect(pm.response.json().home_care_tasks.data).to.have.length(0));");
for (const role of ['doctor','nurse','patient','caregiver']) add(role+' logout','POST','/logout',role,{});
add('Logged out token denied','GET','/profile','caregiver',null,401);
add('Revoke shared family code','DELETE','/patients/{{profile_id}}/family-code','admin');
add('Shared family token is revoked','GET','/family/profile','family',null,401);
add('Admin logout','POST','/logout','admin',{});
const collection={info:{name:'WISAL - Full patient journey (fake data)',schema:'https://schema.getpostman.com/json/collection/v2.1.0/collection.json',description:'Creates synthetic records with a unique run suffix. Set admin_password before running. Records remain for inspection. No AI calls.'},variable:Object.entries(variables).map(([key,value])=>({key,value})),item:items};
collection.event = [{listen:'prerequest',script:{type:'text/javascript',exec:[
  "if (pm.info.requestName === 'Unauthenticated dashboard denied') {",
  "const now = new Date(); pm.collectionVariables.set('run', Date.now().toString());",
  "pm.collectionVariables.set('now', now.toISOString()); pm.collectionVariables.set('today', now.toISOString().slice(0,10));",
  "pm.collectionVariables.set('tomorrow', new Date(+now+86400000).toISOString());",
  "}",
]}}];
fs.writeFileSync(path.join(__dirname,'WISAL-Journey.postman_collection.json'),JSON.stringify(collection,null,2));
console.log('Generated '+items.length+' requests');
