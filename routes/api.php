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

// ==========================================
// PUBLIC ROUTES
// ==========================================

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1');

// ==========================================
// PROTECTED ADMIN ROUTES
// ==========================================

Route::middleware(['auth:sanctum', 'admin'])
    ->group(function () {

        // AUTHENTICATION

        Route::get('/profile', [AuthController::class, 'profile']);

        Route::post('/logout', [AuthController::class, 'logout']);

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