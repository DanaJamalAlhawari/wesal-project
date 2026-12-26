<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\CareTask;
use App\Models\ClinicalInstruction;
use App\Models\MedicationRecord;
use Illuminate\Http\Request;

class MedicationRecordController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'admission_id' => 'nullable|integer|exists:admissions,id',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = MedicationRecord::query()->with([
            'admission:id,patient_id,status',
            'clinicalInstruction:id,title,doctor_id',
            'administeredBy:id,first_name,last_name,role',
            'careTask:id,title,assigned_nurse_id',
        ]);

        if (isset($filters['admission_id'])) {
            $query->where('admission_id', $filters['admission_id']);
        }

        if (isset($filters['date_from'])) {
            $query->whereDate('administered_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->whereDate('administered_at', '<=', $filters['date_to']);
        }

        if ($request->user()->role === 'nurse') {
            $query->where(function ($nurseQuery) use ($request) {
                $nurseQuery->where('administered_by', $request->user()->id)
                    ->orWhereHas('admission.careTasks', function ($taskQuery) use ($request) {
                        $taskQuery->where('assigned_nurse_id', $request->user()->id);
                    });
            });
        } elseif ($request->user()->role === 'doctor') {
            $query->whereHas('admission', fn ($q) => $q->where('doctor_id', $request->user()->id));
        }

        return response()->json([
            'success' => true,
            'medication_records' => $query->latest('administered_at')
                ->paginate($filters['per_page'] ?? 15)->withQueryString(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'admission_id' => 'required|integer|exists:admissions,id',
            'clinical_instruction_id' => 'required|integer|exists:clinical_instructions,id',
            'care_task_id' => 'nullable|integer|exists:care_tasks,id',
            'medication_name' => 'required|string|max:200',
            'dosage' => 'required|numeric|min:0.001|max:9999999.999',
            'dosage_unit' => 'required|string|max:30',
            'administration_route' => 'nullable|string|max:50',
            'scheduled_at' => 'nullable|date',
            'administered_at' => 'required|date|before_or_equal:now',
            'notes' => 'nullable|string',
        ]);

        $admission = Admission::findOrFail($data['admission_id']);
        $instruction = ClinicalInstruction::findOrFail($data['clinical_instruction_id']);

        if (in_array($instruction->status, ['completed', 'cancelled'], true)) {
            return response()->json(['success' => false, 'message' => 'A closed instruction cannot be used for a new medication record.'], 409);
        }

        if ($admission->status !== 'admitted'
            || (int) $instruction->admission_id !== (int) $admission->id) {
            return response()->json([
                'success' => false,
                'message' => 'The medication and instruction must belong to an active admission.',
            ], 409);
        }

        if (!empty($data['care_task_id'])) {
            $task = CareTask::findOrFail($data['care_task_id']);

            if ((int) $task->admission_id !== (int) $admission->id
                || ($task->clinical_instruction_id !== null
                    && (int) $task->clinical_instruction_id !== (int) $instruction->id)
                || ($request->user()->role === 'nurse'
                    && (int) $task->assigned_nurse_id !== (int) $request->user()->id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'The care task is not assigned to this nurse or admission.',
                ], 403);
            }
        } elseif ($request->user()->role === 'nurse'
            && !CareTask::query()
                ->where('admission_id', $admission->id)
                ->where('assigned_nurse_id', $request->user()->id)
                ->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'A nurse must be assigned to a care task for this admission before recording medication.',
            ], 403);
        }

        $record = MedicationRecord::create([
            ...$data,
            'administered_by' => $request->user()->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Medication administration recorded.',
            'medication_record' => $record->load([
                'admission:id,patient_id,status',
                'clinicalInstruction:id,title',
                'administeredBy:id,first_name,last_name,role',
            ]),
        ], 201);
    }

    public function show(Request $request, MedicationRecord $medicationRecord)
    {
        if ($request->user()->role === 'nurse'
            && (int) $medicationRecord->administered_by !== (int) $request->user()->id
            && !$medicationRecord->admission->careTasks()
                ->where('assigned_nurse_id', $request->user()->id)
                ->exists()) {
            return response()->json(['success' => false, 'message' => 'Not allowed.'], 403);
        }

        if ($request->user()->role === 'doctor'
            && (int) $medicationRecord->admission()->value('doctor_id') !== (int) $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Not allowed.'], 403);
        }

        return response()->json([
            'success' => true,
            'medication_record' => $medicationRecord->load([
                'admission:id,patient_id,status',
                'clinicalInstruction:id,title,doctor_id',
                'administeredBy:id,first_name,last_name,role',
                'careTask:id,title,assigned_nurse_id',
            ]),
        ]);
    }
}
