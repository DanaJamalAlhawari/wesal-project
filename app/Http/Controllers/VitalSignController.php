<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\CareTask;
use App\Models\VitalSign;
use App\Models\VitalType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\NursingAccess;
use App\Services\HospitalActivityRecorder;

class VitalSignController extends Controller
{
    public function types()
    {
        return response()->json([
            'success' => true,
            'vital_types' => VitalType::query()
                ->where('is_active', true)
                ->orderByDesc('is_primary')
                ->orderBy('label_en')
                ->get(),
        ]);
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'admission_id' => 'nullable|integer|exists:admissions,id',
            'vital_type_id' => 'nullable|integer|exists:vital_types,id',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = VitalSign::query()->with([
            'admission:id,patient_id,status,doctor_id',
            'vitalType:id,code,label_en,label_ar,default_unit,is_primary',
            'recordedBy:id,first_name,last_name,role',
        ]);

        foreach (['admission_id', 'vital_type_id'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        if (isset($filters['date_from'])) {
            $query->whereDate('measured_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->whereDate('measured_at', '<=', $filters['date_to']);
        }

        if ($request->user()->role === 'nurse') {
            $query->whereHas('admission', fn ($q) => NursingAccess::scope($q, $request->user()));
        } elseif ($request->user()->role === 'doctor') {
            $query->whereHas('admission', function ($admissionQuery) use ($request) {
                $admissionQuery->where('doctor_id', $request->user()->id);
            });
        }

        return response()->json([
            'success' => true,
            'vital_signs' => $query->latest('measured_at')
                ->paginate($filters['per_page'] ?? 15)->withQueryString(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'admission_id' => 'required|integer|exists:admissions,id',
            'vital_type_id' => 'required|integer|exists:vital_types,id',
            'care_task_id' => 'nullable|integer|exists:care_tasks,id',
            'value' => 'required|numeric|min:0|max:9999999.999',
            'secondary_value' => 'nullable|numeric|min:0|max:9999999.999',
            'unit' => 'nullable|string|max:30',
            'measured_at' => 'required|date|before_or_equal:now',
            'requires_review' => 'sometimes|boolean',
            'notes' => 'nullable|string',
        ]);

        return DB::transaction(function () use ($request, $data) {
        $admission = Admission::lockForUpdate()->findOrFail($data['admission_id']);
        if ($request->user()->role === 'nurse') NursingAccess::requireAccess($request->user(), $admission);
        $type = VitalType::findOrFail($data['vital_type_id']);

        if (!$type->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'This vital type is inactive.',
            ], 422);
        }

        if (empty($data['unit']) && empty($type->default_unit)) {
            return response()->json([
                'success' => false,
                'message' => 'A unit is required for this vital type.',
            ], 422);
        }

        if ($admission->status !== 'admitted') {
            return response()->json([
                'success' => false,
                'message' => 'Vital signs can only be recorded for an active admission.',
            ], 409);
        }

        if ($type->supports_secondary_value && !isset($data['secondary_value'])) {
            return response()->json([
                'success' => false,
                'message' => 'A second value is required for this vital type.',
            ], 422);
        }

        if (!$type->supports_secondary_value && isset($data['secondary_value'])) {
            return response()->json([
                'success' => false,
                'message' => 'This vital type does not use a second value.',
            ], 422);
        }

        if (!empty($data['care_task_id'])) {
            $task = CareTask::findOrFail($data['care_task_id']);

            if ((int) $task->admission_id !== (int) $admission->id
                || ($request->user()->role === 'nurse'
                    && (int) $task->assigned_nurse_id !== (int) $request->user()->id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'The care task is not assigned to this nurse or admission.',
                ], 403);
            }
        }

        $sign = VitalSign::create([
            'admission_id' => $admission->id,
            'recorded_by' => $request->user()->id,
            'care_task_id' => $data['care_task_id'] ?? null,
            'vital_type_id' => $type->id,
            'vital_type' => $type->code,
            'value' => $data['value'],
            'secondary_value' => $data['secondary_value'] ?? null,
            'unit' => $data['unit'] ?? $type->default_unit,
            'measured_at' => $data['measured_at'],
            'requires_review' => $data['requires_review'] ?? false,
            'notes' => $data['notes'] ?? null,
        ]);

        HospitalActivityRecorder::record($admission, $request->user()->id, 'vital_recorded', 'تم تسجيل علامة حيوية: '.$type->label_ar);

        return response()->json([
            'success' => true,
            'message' => 'Vital sign recorded.',
            'vital_sign' => $sign->load([
                'admission:id,patient_id,status',
                'vitalType:id,code,label_en,label_ar,default_unit,is_primary',
                'recordedBy:id,first_name,last_name,role',
            ]),
        ], 201);
        });
    }

    public function show(Request $request, VitalSign $vitalSign)
    {
        if ($request->user()->role === 'nurse') NursingAccess::requireAccess($request->user(), $vitalSign->admission);

        if ($request->user()->role === 'doctor'
            && (int) $vitalSign->admission()->value('doctor_id') !== (int) $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Not allowed.'], 403);
        }

        return response()->json([
            'success' => true,
            'vital_sign' => $vitalSign->load([
                'admission:id,patient_id,status',
                'vitalType:id,code,label_en,label_ar,default_unit,is_primary',
                'recordedBy:id,first_name,last_name,role',
                'careTask:id,title,assigned_nurse_id',
            ]),
        ]);
    }
}
