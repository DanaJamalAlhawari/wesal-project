<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\AdmissionController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\PatientCaregiverController;
use App\Http\Controllers\CareGroupController;
use App\Http\Controllers\CareGroupMemberController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\DischargePlanController;
use App\Http\Controllers\HomeCareTaskController;
use App\Http\Controllers\CaregiverInvitationController;
use App\Http\Controllers\CareTaskController;
use App\Http\Controllers\ClinicalInstructionController;
use App\Http\Controllers\MedicationRecordController;
use App\Http\Controllers\VitalSignController;
use App\Http\Controllers\ClinicalAlertController;
use App\Http\Controllers\PatientPortalController;
use App\Http\Controllers\MyNotificationController;
use App\Http\Controllers\ClinicalPortalController;
use App\Http\Controllers\FamilyAccessController;
use App\Http\Controllers\FollowUpController;
use App\Http\Controllers\NurseShiftController;
use App\Http\Controllers\NursingCareController;
use App\Http\Controllers\MedicationOrderController;
use App\Http\Controllers\DoctorWorkspaceController;

Route::middleware(['auth:sanctum', 'role:doctor'])->group(function () {
    Route::get('/clinical/medication-forms', [MedicationOrderController::class, 'forms']);
    Route::post('/clinical/medication-orders/preview', [MedicationOrderController::class, 'preview']);
    Route::post('/clinical/medication-orders', [MedicationOrderController::class, 'store']);
    Route::get('/clinical/admissions/{admission}/medication-orders', [MedicationOrderController::class, 'index']);
    Route::get('/clinical/medication-orders/{order}', [MedicationOrderController::class, 'show']);
    Route::put('/clinical/medication-orders/{order}', [MedicationOrderController::class, 'update']);
});

Route::middleware(['auth:sanctum', 'admin'])->group(function () {
    Route::get('/nurse-shifts', [NurseShiftController::class, 'index']);
    Route::get('/nurse-shifts/template', [NurseShiftController::class, 'template']);
    Route::post('/nurse-shifts', [NurseShiftController::class, 'store']);
    Route::post('/nurse-shifts/import', [NurseShiftController::class, 'import']);
    Route::patch('/nurse-shifts/{nurseShift}/deactivate', [NurseShiftController::class, 'deactivate']);
});
Route::middleware(['auth:sanctum', 'role:nurse'])->group(function () {
    Route::get('/nursing/patients', [NursingCareController::class, 'patients']);
    Route::get('/nursing/admissions/{admission}', [NursingCareController::class, 'details']);
    Route::post('/nursing/admissions/{admission}/meals', [NursingCareController::class, 'checkMeal']);
    Route::patch('/nursing/doses/{dose}/check', [NursingCareController::class, 'checkDose']);
});
Route::middleware(['auth:sanctum', 'role:doctor'])->group(function () {
    Route::post('/clinical/hospital-doses', [NursingCareController::class, 'orderDoses']);
    Route::get('/clinical/admissions/{admission}/hospital-doses', [NursingCareController::class, 'doctorDoses']);
    Route::patch('/clinical/hospital-doses/{dose}/cancel', [NursingCareController::class, 'cancelDose']);
});
Route::middleware(['auth:sanctum', 'role:patient'])->get('/portal/hospital-history', [NursingCareController::class, 'history']);
Route::middleware(['auth:sanctum', 'family'])->group(function () {
    Route::get('/family/hospital-history', [NursingCareController::class, 'history']);
    Route::get('/family/notifications', [NursingCareController::class, 'familyNotifications']);
    Route::patch('/family/notifications/{familyNotification}/read', [NursingCareController::class, 'readNotification']);
});

Route::middleware(['auth:sanctum', 'role:doctor'])->group(function () {
    Route::get('/clinical/follow-up-requests', [FollowUpController::class, 'doctorIndex']);
    Route::post('/clinical/follow-up-requests', [FollowUpController::class, 'store']);
    Route::get('/clinical/follow-up-requests/{followUpRequest}', [FollowUpController::class, 'show']);
    Route::put('/clinical/follow-up-requests/{followUpRequest}', [FollowUpController::class, 'update']);
    Route::patch('/clinical/follow-up-requests/{followUpRequest}/close', [FollowUpController::class, 'close']);
    Route::get('/clinical/follow-up-requests/{followUpRequest}/readings', [FollowUpController::class, 'readings']);
});
Route::middleware(['auth:sanctum', 'role:patient'])->group(function () {
    Route::get('/portal/follow-up-requests', [FollowUpController::class, 'patientIndex']);
    Route::post('/portal/follow-up-requests/{followUpRequest}/readings', [FollowUpController::class, 'record']);
    Route::get('/portal/follow-up-requests/{followUpRequest}/readings', [FollowUpController::class, 'readings']);
});
Route::middleware(['auth:sanctum', 'family'])->group(function () {
    Route::get('/family/follow-up-requests', [FollowUpController::class, 'patientIndex']);
    Route::post('/family/follow-up-requests/{followUpRequest}/readings', [FollowUpController::class, 'record']);
    Route::get('/family/follow-up-requests/{followUpRequest}/readings', [FollowUpController::class, 'readings']);
});

Route::get('/family/relationships', [FamilyAccessController::class, 'relationships']);
Route::get('/portal/family', [FamilyAccessController::class, 'patientFamily'])
    ->middleware(['auth:sanctum', 'role:patient']);
Route::post('/family/join', [FamilyAccessController::class, 'join'])->middleware('throttle:8,1');
Route::middleware(['auth:sanctum', 'admin'])->group(function () {
    Route::post('/patients/{patient}/family-code', [FamilyAccessController::class, 'issueCode']);
    Route::delete('/patients/{patient}/family-code', [FamilyAccessController::class, 'revokeCode']);
    Route::get('/patients/{patient}/family-members', [FamilyAccessController::class, 'members']);
    Route::patch('/family-members/{familyMember}/deactivate', [FamilyAccessController::class, 'deactivateMember']);
});
Route::middleware(['auth:sanctum', 'family'])->prefix('family')->group(function () {
    Route::get('/profile', [FamilyAccessController::class, 'profile']);
    Route::post('/logout', [FamilyAccessController::class, 'logout']);
    Route::get('/patients/{patient}', [PatientPortalController::class, 'show']);
    Route::get('/patients/{patient}/appointments', [PatientPortalController::class, 'appointments']);
    Route::get('/patients/{patient}/discharge-plans', [PatientPortalController::class, 'dischargePlans']);
    Route::get('/patients/{patient}/instructions', [PatientPortalController::class, 'instructions']);
    Route::get('/patients/{patient}/vital-signs', [PatientPortalController::class, 'vitals']);
    Route::get('/patients/{patient}/medication-records', [PatientPortalController::class, 'medications']);
});

Route::middleware(['auth:sanctum', 'role:doctor,nurse'])->prefix('clinical')->group(function () {
    Route::get('/patients', [ClinicalPortalController::class, 'patients']);
    Route::get('/patients/{patient}', [ClinicalPortalController::class, 'showPatient']);
    Route::get('/admissions', [ClinicalPortalController::class, 'admissions']);
    Route::get('/appointments', [ClinicalPortalController::class, 'appointments']);
});
Route::patch('/clinical/appointments/{appointment}/complete', [ClinicalPortalController::class, 'completeAppointment'])
    ->middleware(['auth:sanctum', 'role:doctor']);
Route::middleware(['auth:sanctum', 'role:doctor'])->group(function () {
    Route::get('/clinical/discharge-plans', [ClinicalPortalController::class, 'dischargePlans']);
    Route::get('/clinical/doctor-dashboard', [ClinicalPortalController::class, 'doctorDashboard']);
    Route::get('/clinical/doctor-workspace/overview', [DoctorWorkspaceController::class, 'overview']);
    Route::get('/clinical/doctor-workspace/queue', [DoctorWorkspaceController::class, 'queue']);
    Route::get('/clinical/doctor-workspace/readings', [DoctorWorkspaceController::class, 'readings']);
    Route::get('/clinical/admissions/{admission}', [ClinicalPortalController::class, 'doctorAdmission']);
    Route::get('/clinical/discharge-plans/{dischargePlan}', [ClinicalPortalController::class, 'showDischargePlan']);
});

Route::middleware(['auth:sanctum', 'role:admin,doctor,nurse,patient,caregiver'])->group(function () {
    Route::get('/my/notifications', [MyNotificationController::class, 'index']);
    Route::patch('/my/notifications/{notification}/read', [MyNotificationController::class, 'read']);
});

Route::middleware(['auth:sanctum', 'role:patient,caregiver'])->prefix('portal')->group(function () {
    Route::get('/patients', [PatientPortalController::class, 'index']);
    Route::get('/patients/{patient}', [PatientPortalController::class, 'show']);
    Route::get('/patients/{patient}/appointments', [PatientPortalController::class, 'appointments']);
    Route::get('/patients/{patient}/discharge-plans', [PatientPortalController::class, 'dischargePlans']);
    Route::get('/patients/{patient}/home-care-tasks', [PatientPortalController::class, 'tasks']);
    Route::get('/patients/{patient}/instructions', [PatientPortalController::class, 'instructions']);
    Route::get('/patients/{patient}/vital-signs', [PatientPortalController::class, 'vitals']);
    Route::get('/patients/{patient}/medication-records', [PatientPortalController::class, 'medications']);
});

// ==========================================
// PUBLIC ROUTES
// ==========================================

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1');

Route::post(
    '/caregiver-invitations/{token}/accept',
    [CaregiverInvitationController::class, 'accept']
)->middleware('throttle:8,1');

Route::middleware(['auth:sanctum', 'role:admin,doctor,nurse,patient,caregiver'])->group(function () {
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get(
        '/patients/{patient}/caregiver-invitations',
        [CaregiverInvitationController::class, 'index']
    );

    Route::post(
        '/patients/{patient}/caregiver-invitations',
        [CaregiverInvitationController::class, 'store']
    );

    Route::delete(
        '/caregiver-invitations/{invitation}',
        [CaregiverInvitationController::class, 'revoke']
    );
});

// ==========================================
// PROTECTED ADMIN ROUTES
// ==========================================

Route::middleware(['auth:sanctum', 'admin'])
    ->group(function () {

        // DASHBOARD

        Route::get('/dashboard', [DashboardController::class, 'index']);

        Route::get('/dashboard/statistics', [
            DashboardController::class, 'statistics'
        ]);

        Route::get('/dashboard/charts', [
            DashboardController::class, 'charts'
        ]);

        Route::get('/dashboard/recent-activities', [
            DashboardController::class, 'recentActivities'
        ]);

        Route::get('/dashboard/operational-alerts', [
            DashboardController::class, 'operationalAlerts'
        ]);

        Route::get('/dashboard/staff-workload', [
            DashboardController::class, 'staffWorkload'
        ]);

        Route::get('/dashboard/reports', [
            DashboardController::class, 'reports'
        ]);

        // USER MANAGEMENT

        Route::apiResource('users', UserController::class);

        // HOSPITAL MANAGEMENT

        Route::apiResource('departments', DepartmentController::class);

        Route::apiResource('rooms', RoomController::class);

        // PATIENT MANAGEMENT

        Route::get('/patients/{patient}/journey', [
            DashboardController::class, 'patientJourney'
        ]);

        Route::apiResource('patients', PatientController::class);

        // ADMISSION MANAGEMENT

        Route::patch('/admissions/{admission}/discharge', [
            AdmissionController::class, 'discharge'
        ]);

        Route::patch('/admissions/{admission}/cancel', [
            AdmissionController::class, 'cancel'
        ]);

        Route::apiResource('admissions', AdmissionController::class);

        // APPOINTMENT MANAGEMENT

        Route::patch('/appointments/{appointment}/cancel', [
            AppointmentController::class, 'cancel'
        ]);

        Route::apiResource('appointments', AppointmentController::class);

        // FAMILY ACCESS MANAGEMENT

        Route::apiResource(
            'patient-caregivers',
            PatientCaregiverController::class
        )->parameters([
            'patient-caregivers' => 'patientCaregiver',
        ]);

        // CAREMATE MANAGEMENT

        Route::apiResource(
            'care-groups',
            CareGroupController::class
        )->parameters([
            'care-groups' => 'careGroup',
        ]);

        Route::apiResource(
            'care-group-members',
            CareGroupMemberController::class
        )->parameters([
            'care-group-members' => 'careGroupMember',
        ]);

        // NOTIFICATION MANAGEMENT

        Route::get('/notifications/unread-count', [
            NotificationController::class, 'unreadCount'
        ]);

        Route::patch('/notifications/read-all', [
            NotificationController::class, 'markAllAsRead'
        ]);

        Route::patch('/notifications/{notification}/read', [
            NotificationController::class, 'markAsRead'
        ]);

        Route::apiResource(
            'notifications',
            NotificationController::class
        );

        // DISCHARGE PLAN MANAGEMENT

        Route::get('/discharge-plans/statistics', [
            DischargePlanController::class, 'statistics'
        ]);

        Route::get('/discharge-plans/ready', [
            DischargePlanController::class, 'readyForDischarge'
        ]);

        Route::get('/discharge-plans/pending', [
            DischargePlanController::class, 'pendingPlans'
        ]);

        Route::get('/discharge-plans/without-plan', [
            DischargePlanController::class, 'withoutPlan'
        ]);

        Route::apiResource(
            'discharge-plans',
            DischargePlanController::class
        )->only(['index', 'show'])
         ->parameters([
             'discharge-plans' => 'dischargePlan',
         ]);

        // HOME CARE TASK MANAGEMENT

        Route::patch('/home-care-tasks/{homeCareTask}/start', [HomeCareTaskController::class, 'startMyTask']);
        Route::patch('/home-care-tasks/{homeCareTask}/complete', [HomeCareTaskController::class, 'completeMyTask']);

        Route::get('/home-care-tasks/statistics', [
            HomeCareTaskController::class, 'statistics'
        ]);

        Route::get('/home-care-tasks/overdue', [
            HomeCareTaskController::class, 'overdue'
        ]);

        Route::get('/home-care-tasks/unassigned', [
            HomeCareTaskController::class, 'unassigned'
        ]);

        Route::patch('/home-care-tasks/{homeCareTask}/assign', [
            HomeCareTaskController::class, 'assign'
        ]);

        Route::patch('/home-care-tasks/{homeCareTask}/unassign', [
            HomeCareTaskController::class, 'unassign'
        ]);

        Route::apiResource(
            'home-care-tasks',
            HomeCareTaskController::class
        )->parameters([
            'home-care-tasks' => 'homeCareTask',
        ]);
    });

// ==========================================
// ADMIN AND NURSE ROUTES
// ==========================================

Route::middleware(['auth:sanctum', 'role:admin,nurse'])
    ->group(function () {
        Route::patch('/care-tasks/{careTask}/start', [
            CareTaskController::class, 'start'
        ]);

        Route::patch('/care-tasks/{careTask}/complete', [
            CareTaskController::class, 'complete'
        ]);

        Route::patch('/care-tasks/{careTask}/cancel', [
            CareTaskController::class, 'cancel'
        ]);

        Route::apiResource('care-tasks', CareTaskController::class)
            ->parameters([
                'care-tasks' => 'careTask',
            ]);
    });

Route::middleware(['auth:sanctum', 'role:caregiver'])
    ->group(function () {
        Route::get('/my/home-care-tasks', [HomeCareTaskController::class, 'myTasks']);
        Route::patch('/my/home-care-tasks/{homeCareTask}/start', [HomeCareTaskController::class, 'startMyTask']);
        Route::patch('/my/home-care-tasks/{homeCareTask}/complete', [HomeCareTaskController::class, 'completeMyTask']);
    });

Route::middleware(['auth:sanctum', 'role:admin,doctor'])
    ->group(function () {
        Route::post('/discharge-plans', [DischargePlanController::class, 'store']);
        Route::put('/discharge-plans/{dischargePlan}', [DischargePlanController::class, 'update']);
        Route::patch('/discharge-plans/{dischargePlan}', [DischargePlanController::class, 'update']);
        Route::patch('/discharge-plans/{dischargePlan}/submit', [DischargePlanController::class, 'submit']);
        Route::patch('/discharge-plans/{dischargePlan}/approve', [DischargePlanController::class, 'approve']);
        Route::patch('/discharge-plans/{dischargePlan}/cancel', [DischargePlanController::class, 'cancel']);
    });

// ==========================================
// CLINICAL CARE ROUTES
// ==========================================

Route::middleware(['auth:sanctum', 'role:admin,doctor,nurse'])
    ->group(function () {
        Route::get('/clinical-instructions', [ClinicalInstructionController::class, 'index']);
        Route::get('/clinical-instructions/{clinicalInstruction}', [ClinicalInstructionController::class, 'show']);

        Route::get('/vital-types', [VitalSignController::class, 'types']);
        Route::get('/vital-signs', [VitalSignController::class, 'index']);
        Route::get('/vital-signs/{vitalSign}', [VitalSignController::class, 'show']);
        Route::get('/medication-records', [MedicationRecordController::class, 'index']);
        Route::get('/medication-records/{medicationRecord}', [MedicationRecordController::class, 'show']);

        Route::get('/clinical-alerts', [ClinicalAlertController::class, 'index']);
        Route::get('/clinical-alerts/{clinicalAlert}', [ClinicalAlertController::class, 'show']);
        Route::patch('/clinical-alerts/{clinicalAlert}/acknowledge', [ClinicalAlertController::class, 'acknowledge']);
        Route::patch('/clinical-alerts/{clinicalAlert}/resolve', [ClinicalAlertController::class, 'resolve']);
    });

Route::middleware(['auth:sanctum', 'role:admin,doctor'])
    ->group(function () {
        Route::post('/clinical-alerts', [ClinicalAlertController::class, 'store']);
        Route::patch('/clinical-alerts/{clinicalAlert}/cancel', [ClinicalAlertController::class, 'cancel']);

        Route::post('/clinical-instructions', [ClinicalInstructionController::class, 'store']);
        Route::put('/clinical-instructions/{clinicalInstruction}', [ClinicalInstructionController::class, 'update']);
        Route::patch('/clinical-instructions/{clinicalInstruction}', [ClinicalInstructionController::class, 'update']);
        Route::patch('/clinical-instructions/{clinicalInstruction}/start', [ClinicalInstructionController::class, 'start']);
        Route::patch('/clinical-instructions/{clinicalInstruction}/complete', [ClinicalInstructionController::class, 'complete']);
        Route::delete('/clinical-instructions/{clinicalInstruction}', [ClinicalInstructionController::class, 'destroy']);
    });

Route::middleware(['auth:sanctum', 'role:admin,nurse'])
    ->group(function () {
        Route::post('/medication-records', [MedicationRecordController::class, 'store'])->middleware('role:admin');

        Route::post('/vital-signs', [VitalSignController::class, 'store']);
    });
