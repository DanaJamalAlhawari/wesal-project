<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Patient;
use App\Models\Department;
use App\Models\Room;
use App\Models\Admission;
use App\Models\Appointment;
use App\Models\CareGroup;
use App\Models\CareGroupMember;
use App\Models\HomeCareTask;
use App\Models\CareTask;
use App\Models\Notification;
use App\Models\DischargePlan;
use App\Models\PatientCaregiver;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    // ==========================================
    // MAIN DASHBOARD
    // ==========================================

    public function index(Request $request)
    {
        return response()->json([
            'success' => true,
            'statistics' => $this->getStatistics($request),
            'charts' => $this->getCharts(7),
            'recent_activities' => $this->getRecentActivities(10),
            'operational_alerts' => $this->getOperationalAlerts(),
        ]);
    }

    // ==========================================
    // STATISTICS
    // ==========================================

    public function statistics(Request $request)
    {
        return response()->json([
            'success' => true,
            'statistics' => $this->getStatistics($request),
        ]);
    }

    private function getStatistics(Request $request): array
    {
        $now = now();

        $operationalRooms = Room::query()
            ->where('status', '!=', 'maintenance')
            ->whereHas('department', function ($q) {
                $q->where('is_active', true);
            });

        $totalBeds = (clone $operationalRooms)
            ->sum('capacity');

        $occupiedBeds = Admission::query()
            ->where('status', 'admitted')
            ->whereIn(
                'room_id',
                (clone $operationalRooms)->select('id')
            )
            ->count();

        $availableBeds = (clone $operationalRooms)
            ->withCount('activeAdmissions')
            ->get()
            ->sum(function ($room) {
                return max(
                    0,
                    $room->capacity - $room->active_admissions_count
                );
            });

        $totalHomeTasks = HomeCareTask::count();

        $completedHomeTasks = HomeCareTask::where(
            'status',
            'completed'
        )->count();

        $eligibleHomeTasks = HomeCareTask::where(
            'status',
            '!=',
            'cancelled'
        )->count();

        return [
            'users' => [
                'total' => User::count(),
                'admins' => User::where('role', 'admin')->count(),
                'doctors' => User::where('role', 'doctor')->count(),
                'nurses' => User::where('role', 'nurse')->count(),
                'patient_accounts' => User::where('role', 'patient')->count(),
                'family_accounts' => User::where('role', 'caregiver')->count(),
                'caregiver_accounts' => User::where('role', 'caregiver')->count(),

                'active_doctors' => User::where('role', 'doctor')
                    ->where('status', 'active')->count(),

                'active_nurses' => User::where('role', 'nurse')
                    ->where('status', 'active')->count(),

                'active' => User::where('status', 'active')->count(),
                'inactive' => User::where('status', 'inactive')->count(),
                'suspended' => User::where('status', 'suspended')->count(),
            ],

            'patients' => [
                'total' => Patient::count(),

                'currently_admitted' => Patient::whereHas(
                    'admissions',
                    fn ($q) => $q->where('status', 'admitted')
                )->count(),

                'not_currently_admitted' => Patient::whereDoesntHave(
                    'admissions',
                    fn ($q) => $q->where('status', 'admitted')
                )->count(),

                'registered_today' => Patient::whereDate(
                    'created_at',
                    today()
                )->count(),
            ],

            'departments' => [
                'total' => Department::count(),
                'active' => Department::where('is_active', true)->count(),
                'inactive' => Department::where('is_active', false)->count(),
            ],

            'rooms' => [
                'total' => Room::count(),
                'available' => Room::where('status', 'available')->count(),
                'occupied' => Room::where('status', 'occupied')->count(),
                'maintenance' => Room::where('status', 'maintenance')->count(),

                'total_operational_beds' => (int) $totalBeds,
                'occupied_beds' => $occupiedBeds,
                'available_beds' => (int) $availableBeds,

                'occupancy_rate' => $totalBeds > 0
                    ? round(($occupiedBeds / $totalBeds) * 100, 2)
                    : 0,
            ],

            'admissions' => [
                'total' => Admission::count(),
                'active' => Admission::where('status', 'admitted')->count(),
                'discharged' => Admission::where('status', 'discharged')->count(),
                'cancelled' => Admission::where('status', 'cancelled')->count(),

                'admitted_today' => Admission::whereDate(
                    'admission_date',
                    today()
                )->where('status', '!=', 'cancelled')->count(),

                'discharged_today' => Admission::whereDate(
                    'discharge_date',
                    today()
                )->where('status', 'discharged')->count(),
            ],

            'appointments' => [
                'total' => Appointment::count(),
                'scheduled' => Appointment::where('status', 'scheduled')->count(),
                'completed' => Appointment::where('status', 'completed')->count(),
                'cancelled' => Appointment::where('status', 'cancelled')->count(),
                'missed' => Appointment::where('status', 'missed')->count(),

                'upcoming' => Appointment::where('status', 'scheduled')
                    ->where('scheduled_at', '>=', $now)
                    ->count(),

                'today' => Appointment::where('status', 'scheduled')
                    ->whereDate('scheduled_at', today())
                    ->count(),
            ],

            'nursing_tasks' => [
                'total' => CareTask::count(),
                'pending' => CareTask::where('status', 'pending')->count(),
                'in_progress' => CareTask::where('status', 'in_progress')->count(),
                'completed' => CareTask::where('status', 'completed')->count(),

                'overdue' => CareTask::whereIn(
                    'status',
                    ['pending', 'in_progress']
                )->where('scheduled_at', '<', $now)->count(),
            ],

            'care_mate' => [
                'total_groups' => CareGroup::count(),

                'enabled_groups' => CareGroup::where(
                    'is_active',
                    true
                )->count(),

                'total_memberships' => CareGroupMember::count(),

                'enabled_memberships' => CareGroupMember::where(
                    'is_active',
                    true
                )->count(),

                'total_tasks' => $totalHomeTasks,
                'completed_tasks' => $completedHomeTasks,

                'pending_tasks' => HomeCareTask::where(
                    'status',
                    'pending'
                )->count(),

                'overdue_tasks' => HomeCareTask::whereIn(
                    'status',
                    ['pending', 'in_progress']
                )->where('scheduled_at', '<', $now)->count(),

                'unassigned_tasks' => HomeCareTask::whereNull(
                    'assigned_member_id'
                )->whereIn(
                    'status',
                    ['pending', 'in_progress']
                )->count(),

                'completion_rate' => $eligibleHomeTasks > 0
                    ? round(
                        ($completedHomeTasks / $eligibleHomeTasks) * 100,
                        2
                    )
                    : 0,
            ],

            'notifications' => [
                'total' => Notification::where(
                    'user_id',
                    $request->user()->id
                )->count(),

                'unread' => Notification::where(
                    'user_id',
                    $request->user()->id
                )->whereNull('read_at')->count(),
            ],
        ];
    }

    // ==========================================
    // CHARTS
    // ==========================================

    public function charts(Request $request)
    {
        $validated = $request->validate([
            'days' => 'nullable|integer|min:7|max:90',
        ]);

        return response()->json([
            'success' => true,
            'charts' => $this->getCharts(
                $validated['days'] ?? 7
            ),
        ]);
    }

    private function getCharts(int $days): array
    {
        $startDate = today()->subDays($days - 1);
        $endDate = today()->endOfDay();

        $admissions = Admission::query()
            ->whereBetween('admission_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->selectRaw('DATE(admission_date) as date, COUNT(*) as total')
            ->groupByRaw('DATE(admission_date)')
            ->pluck('total', 'date');

        $discharges = Admission::query()
            ->whereBetween('discharge_date', [$startDate, $endDate])
            ->where('status', 'discharged')
            ->selectRaw('DATE(discharge_date) as date, COUNT(*) as total')
            ->groupByRaw('DATE(discharge_date)')
            ->pluck('total', 'date');

        $labels = [];
        $admissionData = [];
        $dischargeData = [];

        for ($i = 0; $i < $days; $i++) {
            $date = $startDate->copy()
                ->addDays($i)->toDateString();

            $labels[] = $date;
            $admissionData[] = (int) ($admissions[$date] ?? 0);
            $dischargeData[] = (int) ($discharges[$date] ?? 0);
        }

        $departmentAdmissions = Department::query()
            ->select('id', 'name')
            ->withCount([
                'admissions as active_admissions_count' =>
                    fn ($q) => $q->where(
                        'admissions.status',
                        'admitted'
                    ),
            ])->orderBy('name')->get();

        return [
            'admissions_over_time' => [
                'labels' => $labels,
                'admissions' => $admissionData,
                'discharges' => $dischargeData,
            ],

            'users_by_role' => $this->groupedChart(
                User::query(),
                'role',
                ['admin', 'doctor', 'nurse', 'patient', 'family']
            ),

            'rooms_by_status' => $this->groupedChart(
                Room::query(),
                'status',
                ['available', 'occupied', 'maintenance']
            ),

            'appointments_by_status' => $this->groupedChart(
                Appointment::query(),
                'status',
                ['scheduled', 'completed', 'cancelled', 'missed']
            ),

            'home_tasks_by_status' => $this->groupedChart(
                HomeCareTask::query(),
                'status',
                ['pending', 'in_progress', 'completed', 'cancelled']
            ),

            'admissions_by_department' => [
                'labels' => $departmentAdmissions->pluck('name'),
                'data' => $departmentAdmissions
                    ->pluck('active_admissions_count'),
            ],
        ];
    }

    private function groupedChart(
        $query,
        string $column,
        array $labels
    ): array {
        $counts = $query
            ->selectRaw("$column, COUNT(*) as total")
            ->groupBy($column)
            ->pluck('total', $column);

        return [
            'labels' => $labels,
            'data' => array_map(
                fn ($label) => (int) ($counts[$label] ?? 0),
                $labels
            ),
        ];
    }

    // ==========================================
    // RECENT ACTIVITIES
    // ==========================================

    public function recentActivities(Request $request)
    {
        $validated = $request->validate([
            'limit' => 'nullable|integer|min:1|max:50',
        ]);

        return response()->json([
            'success' => true,
            'recent_activities' => $this->getRecentActivities(
                $validated['limit'] ?? 10
            ),
        ]);
    }

    private function getRecentActivities(int $limit): array
    {
        $sources = [
            [User::class, 'user_created', 'New user registered'],
            [Patient::class, 'patient_created', 'New patient registered'],
            [Admission::class, 'admission_created', 'New admission created'],
            [Appointment::class, 'appointment_created', 'New appointment registered'],
            [CareGroup::class, 'care_group_created', 'New care group created'],
            [Department::class, 'department_created', 'New department created'],
            [Room::class, 'room_created', 'New room created'],
        ];

        $activities = collect();

        foreach ($sources as [$model, $type, $title]) {

            $records = $model::query()
                ->select('id', 'created_at')
                ->latest('created_at')
                ->limit($limit)
                ->get()
                ->map(fn ($record) => [
                    'id' => $record->id,
                    'type' => $type,
                    'title' => $title,
                    'description' => $title . '.',
                    'created_at' => $record->created_at,
                ]);

            $activities = $activities->concat($records);
        }

        $discharges = Admission::query()
            ->where('status', 'discharged')
            ->whereNotNull('discharge_date')
            ->select('id', 'discharge_date')
            ->latest('discharge_date')
            ->limit($limit)
            ->get()
            ->map(fn ($record) => [
                'id' => $record->id,
                'type' => 'patient_discharged',
                'title' => 'Patient discharged',
                'description' => 'A hospital admission was completed.',
                'created_at' => $record->discharge_date,
            ]);

        return $activities
            ->concat($discharges)
            ->sortByDesc('created_at')
            ->take($limit)
            ->values()
            ->all();
    }

    // ==========================================
    // OPERATIONAL ALERTS
    // ==========================================

    public function operationalAlerts()
    {
        return response()->json([
            'success' => true,
            'operational_alerts' => $this->getOperationalAlerts(),
        ]);
    }

    private function getOperationalAlerts(): array
    {
        $now = now();

        $alerts = [
            [
                'type' => 'full_rooms',
                'title' => 'Rooms at full capacity',
                'priority' => 'medium',
                'count' => Room::where('status', 'occupied')->count(),
                'target' => 'rooms?status=occupied',
            ],

            [
                'type' => 'overdue_nursing_tasks',
                'title' => 'Overdue nursing tasks',
                'priority' => 'high',
                'count' => CareTask::whereIn(
                    'status',
                    ['pending', 'in_progress']
                )->where('scheduled_at', '<', $now)->count(),
                'target' => null,
            ],

            [
                'type' => 'pending_discharge_plans',
                'title' => 'Discharge plans awaiting approval',
                'priority' => 'medium',
                'count' => DischargePlan::where(
                    'status',
                    'pending_approval'
                )->whereHas(
                    'admission',
                    fn ($q) => $q->where('status', 'admitted')
                )->count(),
                'target' => 'discharge-plans/pending',
            ],

            [
                'type' => 'expired_caregiver_authorizations',
                'title' => 'Expired caregiver authorizations',
                'priority' => 'high',
                'count' => PatientCaregiver::where(
                    'is_active',
                    true
                )->whereNotNull('valid_until')
                    ->where('valid_until', '<', $now)
                    ->count(),
                'target' => 'patient-caregivers',
            ],

            [
                'type' => 'unassigned_home_tasks',
                'title' => 'Unassigned home care tasks',
                'priority' => 'medium',
                'count' => HomeCareTask::whereNull(
                    'assigned_member_id'
                )->whereIn(
                    'status',
                    ['pending', 'in_progress']
                )->count(),
                'target' => 'home-care-tasks/unassigned',
            ],

            [
                'type' => 'overdue_home_tasks',
                'title' => 'Overdue home care tasks',
                'priority' => 'high',
                'count' => HomeCareTask::whereIn(
                    'status',
                    ['pending', 'in_progress']
                )->where('scheduled_at', '<', $now)->count(),
                'target' => 'home-care-tasks/overdue',
            ],

            [
                'type' => 'past_scheduled_appointments',
                'title' => 'Past appointments awaiting status update',
                'priority' => 'medium',
                'count' => Appointment::where('status', 'scheduled')
                    ->whereRaw(
                        'DATE_ADD(scheduled_at, INTERVAL COALESCE(duration_minutes, 30) MINUTE) < ?',
                        [$now->toDateTimeString()]
                    )->count(),
                'target' => 'appointments?status=scheduled',
            ],

            [
                'type' => 'ready_for_discharge',
                'title' => 'Approved discharge plans',
                'priority' => 'low',
                'count' => DischargePlan::where('status', 'approved')
                    ->whereNotNull('approved_by')
                    ->whereNotNull('approved_at')
                    ->whereHas(
                        'admission',
                        fn ($q) => $q->where('status', 'admitted')
                    )->count(),
                'target' => 'discharge-plans/ready',
            ],
        ];

        return collect($alerts)
            ->filter(fn ($alert) => $alert['count'] > 0)
            ->sortByDesc(fn ($alert) => [
                'low' => 1,
                'medium' => 2,
                'high' => 3,
            ][$alert['priority']])
            ->values()
            ->all();
    }

    // ==========================================
    // STAFF WORKLOAD
    // ==========================================

    public function staffWorkload(Request $request)
    {
        $validated = $request->validate([
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $perPage = $validated['per_page'] ?? 10;

        $doctors = User::query()
            ->select('id', 'first_name', 'last_name', 'status')
            ->where('role', 'doctor')
            ->withCount([
                'doctorAdmissions as active_patients_count' =>
                    fn ($q) => $q->where('status', 'admitted'),

                'appointments as upcoming_appointments_count' =>
                    fn ($q) => $q
                        ->where('status', 'scheduled')
                        ->where('scheduled_at', '>=', now()),
            ])
            ->orderByDesc('active_patients_count')
            ->paginate($perPage, ['*'], 'doctors_page')
            ->withQueryString();

        $nurses = User::query()
            ->select('id', 'first_name', 'last_name', 'status')
            ->where('role', 'nurse')
            ->withCount([
                'assignedCareTasks as assigned_tasks_count',

                'assignedCareTasks as pending_tasks_count' =>
                    fn ($q) => $q->whereIn(
                        'status',
                        ['pending', 'in_progress']
                    ),

                'completedCareTasks as completed_tasks_count' =>
                    fn ($q) => $q->where('status', 'completed'),

                'assignedCareTasks as overdue_tasks_count' =>
                    fn ($q) => $q
                        ->whereIn('status', ['pending', 'in_progress'])
                        ->where('scheduled_at', '<', now()),
            ])
            ->orderByDesc('pending_tasks_count')
            ->paginate($perPage, ['*'], 'nurses_page')
            ->withQueryString();

        return response()->json([
            'success' => true,
            'doctors' => $doctors,
            'nurses' => $nurses,
        ]);
    }

    // ==========================================
    // PATIENT JOURNEY
    // ==========================================

    public function patientJourney(Patient $patient)
    {
        $timeline = collect([
            [
                'type' => 'registration',
                'title' => 'Patient registered',
                'date' => $patient->created_at,
                'status' => 'completed',
            ],
        ]);

        $admissions = $patient->admissions()
            ->select([
                'id',
                'patient_id',
                'room_id',
                'doctor_id',
                'admission_date',
                'discharge_date',
                'status',
            ])
            ->with([
                'room:id,department_id,room_number',
                'room.department:id,name',
                'doctor' => fn ($q) => $q->withTrashed()
                    ->select('id', 'first_name', 'last_name'),
                'dischargePlan:id,admission_id,status,approved_at,planned_discharge_date',
            ])
            ->get();

        foreach ($admissions as $admission) {

            $timeline->push([
                'type' => 'admission',
                'title' => 'Hospital admission',
                'date' => $admission->admission_date,
                'status' => $admission->status,
                'admission_id' => $admission->id,
                'room' => $admission->room,
                'doctor' => $admission->doctor,
            ]);

            if (
                $admission->dischargePlan
                && $admission->dischargePlan->approved_at
            ) {
                $timeline->push([
                    'type' => 'discharge_approval',
                    'title' => 'Discharge plan approved',
                    'date' => $admission->dischargePlan->approved_at,
                    'status' => $admission->dischargePlan->status,
                    'admission_id' => $admission->id,
                ]);
            }

            if (
                $admission->status === 'discharged'
                && $admission->discharge_date
            ) {
                $timeline->push([
                    'type' => 'discharge',
                    'title' => 'Patient discharged',
                    'date' => $admission->discharge_date,
                    'status' => 'completed',
                    'admission_id' => $admission->id,
                ]);
            }
        }

        foreach (
            $patient->appointments()
                ->select('id', 'scheduled_at', 'status')
                ->get() as $appointment
        ) {
            $timeline->push([
                'type' => 'appointment',
                'title' => 'Medical appointment',
                'date' => $appointment->scheduled_at,
                'status' => $appointment->status,
                'appointment_id' => $appointment->id,
            ]);
        }

        foreach (
            $patient->careGroups()
                ->select('id', 'name', 'created_at', 'is_active')
                ->get() as $group
        ) {
            $timeline->push([
                'type' => 'home_care',
                'title' => 'CareMate group created',
                'date' => $group->created_at,
                'status' => $group->is_active ? 'active' : 'inactive',
                'care_group_id' => $group->id,
            ]);
        }

        return response()->json([
            'success' => true,

            'patient' => $patient->only([
                'id',
                'first_name',
                'last_name',
                'medical_record_number',
            ]),

            'timeline' => $timeline
                ->sortBy('date')
                ->values(),
        ]);
    }

    // ==========================================
    // REPORTS
    // ==========================================

    public function reports(Request $request)
    {
        $validated = $request->validate([
            'date_from' => 'required|date_format:Y-m-d',
            'date_to' => 'required|date_format:Y-m-d|after_or_equal:date_from',
        ]);

        $from = $validated['date_from'];
        $to = $validated['date_to'];

        $admissions = Admission::query()
            ->whereDate('admission_date', '>=', $from)
            ->whereDate('admission_date', '<=', $to);

        $appointments = Appointment::query()
            ->whereDate('scheduled_at', '>=', $from)
            ->whereDate('scheduled_at', '<=', $to);

        $tasks = HomeCareTask::query()
            ->whereDate('scheduled_at', '>=', $from)
            ->whereDate('scheduled_at', '<=', $to);

        return response()->json([
            'success' => true,

            'period' => [
                'date_from' => $from,
                'date_to' => $to,
            ],

            'reports' => [
                'admissions' => [
                    'total' => (clone $admissions)->count(),

                    'active' => (clone $admissions)
                        ->where('status', 'admitted')->count(),

                    'discharged' => (clone $admissions)
                        ->where('status', 'discharged')->count(),

                    'cancelled' => (clone $admissions)
                        ->where('status', 'cancelled')->count(),

                    'discharge_events_in_period' => Admission::query()
                        ->where('status', 'discharged')
                        ->whereDate('discharge_date', '>=', $from)
                        ->whereDate('discharge_date', '<=', $to)
                        ->count(),
                ],

                'appointments' => [
                    'total' => (clone $appointments)->count(),
                    'scheduled' => (clone $appointments)
                        ->where('status', 'scheduled')->count(),
                    'completed' => (clone $appointments)
                        ->where('status', 'completed')->count(),
                    'cancelled' => (clone $appointments)
                        ->where('status', 'cancelled')->count(),
                    'missed' => (clone $appointments)
                        ->where('status', 'missed')->count(),
                ],

                'home_care_tasks' => [
                    'total' => (clone $tasks)->count(),
                    'completed' => (clone $tasks)
                        ->where('status', 'completed')->count(),
                    'pending' => (clone $tasks)
                        ->where('status', 'pending')->count(),
                    'in_progress' => (clone $tasks)
                        ->where('status', 'in_progress')->count(),
                    'cancelled' => (clone $tasks)
                        ->where('status', 'cancelled')->count(),
                ],

                'new_patients' => Patient::query()
                    ->whereDate('created_at', '>=', $from)
                    ->whereDate('created_at', '<=', $to)
                    ->count(),

                'new_users' => User::query()
                    ->whereDate('created_at', '>=', $from)
                    ->whereDate('created_at', '<=', $to)
                    ->count(),
            ],
        ]);
    }
}
