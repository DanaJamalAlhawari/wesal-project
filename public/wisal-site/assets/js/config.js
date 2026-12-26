/* ==========================================================================
   WISAL | CONFIGURATION (config.js)
   Centralized Configuration & Development Demo Settings
   ========================================================================== */

const WISAL_CONFIG = {
    // Platform Details
    APP_NAME_EN: "WISAL",
    APP_NAME_AR: "وصال",
    VERSION: "2.1.0-alpha",

    // Development Demo Mode Flag (Requirement 1 & 8)
    // When true: enables 1-click role logins and demo switcher widget
    // When false: enforces strictly authenticated backend API routes
    DEMO_MODE: true,

    // Backend API Base URL (For future Laravel REST API integration)
    API_BASE_URL: "http://127.0.0.1:8000/api/v1",
    API_TIMEOUT_MS: 8000,

    // Storage Keys
    STORAGE_KEYS: {
        AUTH_TOKEN: "wisal_auth_token",
        CURRENT_USER: "wisal_current_user",
        LANGUAGE: "wisal_language",
        SIDEBAR_COLLAPSED: "wisal_sidebar_collapsed"
    },

    // Five Authorized Roles
    ROLES: {
        ADMIN: "admin",
        DOCTOR: "doctor",
        NURSE: "nurse",
        PATIENT: "patient",
        FAMILY: "family"
    },

    // Role Landing Routes
    ROLE_ROUTES: {
        admin: "app/admin.html",
        doctor: "app/doctor.html",
        nurse: "app/nurse.html",
        patient: "app/patient.html",
        family: "app/family.html"
    },

    // Predefined Realistic Jordanian Demo Personas (Fictional demonstration data)
    DEMO_USERS: {
        admin: {
            id: 101,
            role: "admin",
            name_en: "Eng. Tariq Al-Majali",
            name_ar: "م. طارق المجالي",
            title_en: "Hospital Operations Director",
            title_ar: "مدير العمليات التشغيلية للمستشفى",
            department_en: "Executive Administration",
            department_ar: "الإدارة التنفيذية",
            hospital_en: "Amman Specialized Medical Center",
            hospital_ar: "مركز عمّان الطبي المتخصص",
            email: "admin@wisal.jo",
            avatar: "assets/images/avatars/admin.jpg",
            initials: "TM",
            unread_notifications: 3,
            unread_alerts: 1
        },
        doctor: {
            id: 204,
            role: "doctor",
            name_en: "Dr. Rania Haddad, MD",
            name_ar: "د. رانيا حداد",
            title_en: "Consultant Cardiologist & Inpatient Lead",
            title_ar: "استشارية أمراض القلب ورئيسة القسم الداخلي",
            department_en: "Department of Cardiology",
            department_ar: "قسم أمراض وجراحة القلب",
            hospital_en: "Amman Specialized Medical Center",
            hospital_ar: "مركز عمّان الطبي المتخصص",
            email: "dr.rania@wisal.jo",
            avatar: "assets/images/avatars/doctor.jpg",
            initials: "RH",
            license_no: "JO-MED-84920",
            assigned_patients_count: 12,
            pending_orders_count: 4,
            unread_notifications: 5,
            unread_alerts: 2
        },
        nurse: {
            id: 308,
            role: "nurse",
            name_en: "Nurse Ahmad Qasim, BSN, RN",
            name_ar: "الممرض أحمد قاسم",
            title_en: "Senior Charge Nurse — Inpatient Care",
            title_ar: "ممرض مسؤول — قسم الرعاية السريرية",
            department_en: "Inpatient Ward 3B (Cardiology)",
            department_ar: "الجناح السريري 3B (أمراض القلب)",
            hospital_en: "Amman Specialized Medical Center",
            hospital_ar: "مركز عمّان الطبي المتخصص",
            email: "ahmad.nurse@wisal.jo",
            avatar: "assets/images/avatars/nurse.jpg",
            initials: "AQ",
            shift_en: "Day Shift (07:00 - 15:30)",
            shift_ar: "المناوبة الصباحية (07:00 - 15:30)",
            active_shift_tasks_count: 8,
            pending_medications_count: 3,
            unread_notifications: 4,
            unread_alerts: 1
        },
        patient: {
            id: 412,
            role: "patient",
            name_en: "Yousef Al-Khalidi",
            name_ar: "يوسف الخالدي",
            title_en: "Inpatient / Post-PCI Recovery",
            title_ar: "مريض سريري / مرحلة التعافي بعد القسطرة",
            department_en: "Cardiology Inpatient Ward",
            department_ar: "جناح أمراض القلب الداخلي",
            hospital_en: "Amman Specialized Medical Center",
            hospital_ar: "مركز عمّان الطبي المتخصص",
            email: "yousef.khalidi@gmail.com",
            avatar: "assets/images/avatars/patient.jpg",
            initials: "YK",
            national_id: "9681023491",
            mrn: "AMC-2026-8941",
            room_en: "Room 312 — Bed A",
            room_ar: "غرفة 312 — سرير أ",
            admission_date: "2026-11-01",
            expected_discharge: "2026-11-06",
            attending_doctor_en: "Dr. Rania Haddad",
            attending_doctor_ar: "د. رانيا حداد",
            unread_notifications: 2,
            unread_alerts: 0
        },
        family: {
            id: 501,
            role: "family",
            name_en: "Layla Al-Khalidi",
            name_ar: "ليلى الخالدي",
            title_en: "Authorized Primary Family Caregiver",
            title_ar: "مرافقة ومقدمة الرعاية الأسرية المعتمدة",
            relationship_en: "Daughter (Primary Caregiver)",
            relationship_ar: "الابنة (مقدمة الرعاية الأساسية)",
            patient_name_en: "Yousef Al-Khalidi",
            patient_name_ar: "يوسف الخالدي",
            patient_id: 412,
            access_level: "full_caremate",
            hospital_en: "Amman Specialized Medical Center",
            hospital_ar: "مركز عمّان الطبي المتخصص",
            email: "layla.khalidi@outlook.com",
            avatar: "assets/images/avatars/family.jpg",
            initials: "LK",
            caremate_active_tasks_count: 5,
            unread_notifications: 3,
            unread_alerts: 0
        }
    }
};

// Make accessible to all browser scripts
if (typeof window !== "undefined") {
    window.WISAL_CONFIG = WISAL_CONFIG;
}
