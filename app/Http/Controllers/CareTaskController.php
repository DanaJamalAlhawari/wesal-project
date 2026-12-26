<?php

namespace App\Http\Controllers;

use App\Models\CareTask;
use App\Models\Admission;
use App\Models\ClinicalInstruction;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CareTaskController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'admission_id' => 'nullable|integer|exists:admissions,id',
            'assigned_nurse_id' => 'nullable|integer|exists:users,id',
            'status' => 'nullable|in:pending,in_progress,completed,cancelled',
            'priority' => 'nullable|in:low,medium,high,urgent',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = CareTask::query()->with([
            'admission:id,patient_id,status',
            'clinicalInstruction:id,title',
            'assignedNurse:id,first_name,last_name,email,role,status',
            'createdBy:id,first_name,last_name',
            'completedBy:id,first_name,last_name',
        ]);

        foreach (['admission_id', 'assigned_nurse_id', 'status', 'priority'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        if ($request->user()->role === 'nurse') {
            $query->where('assigned_nurse_id', $request->user()->id);
            $query->whereHas('admission', fn ($q) => \App\Services\NursingAccess::scope($q, $request->user()));
        }

        return response()->json([
            'success' => true,
            'tasks' => $query->orderByDesc('scheduled_at')
                ->paginate($filters['per_page'] ?? 15)
                ->withQueryString(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'admission_id' => 'required|integer|exists:admissions,id',
            'clinical_instruction_id' => 'nullable|integer|exists:clinical_instructions,id',
            'assigned_nurse_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', 'nurse')
                    ->where('status', 'active')
                    ->whereNull('deleted_at'),
            ],
            'title' => 'required|string|max:200',
            'description' => 'nullable|string',
            'priority' => 'sometimes|in:low,medium,high,urgent',
            'scheduled_at' => 'required|date',
        ]);

        $admission = Admission::findOrFail($data['admission_id']);

        if ($request->user()->role === 'nurse') \App\Services\NursingAccess::requireAccess($request->user(), $admission);

        if (
            $request->user()->role === 'nurse'
            && isset($data['assigned_nurse_id'])
            && (int) $data['assigned_nurse_id'] !== (int) $request->user()->id
        ) {
            return $this->forbidden();
        }

        if ($admission->status !== 'admitted') {
            return response()->json([
                'success' => false,
                'message' => 'A care task can only be added to an active admission.',
            ], 409);
        }

        if (!empty($data['clinical_instruction_id'])) {
            $instruction = ClinicalInstruction::findOrFail(
                $data['clinical_instruction_id']
            );

            if ((int) $instruction->admission_id !== (int) $admission->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'The instruction must belong to the selected admission.',
                ], 422);
            }
        }

        $task = CareTask::create([
            'admission_id' => $admission->id,
            'clinical_instruction_id' => $data['clinical_instruction_id'] ?? null,
            'assigned_nurse_id' => $request->user()->role === 'nurse'
                ? $request->user()->id
                : $data['assigned_nurse_id'],
            'created_by' => $request->user()->id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'priority' => $data['priority'] ?? 'medium',
            'status' => 'pending',
            'scheduled_at' => $data['scheduled_at'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Care task created successfully.',
            'task' => $task->load([
                'admission:id,patient_id,status',
                'assignedNurse:id,first_name,last_name,email,role,status',
                'createdBy:id,first_name,last_name',
            ]),
        ], 201);
    }

    public function show(Request $request, CareTask $careTask)
    {
        if (!$this->canAccessTask($request, $careTask)) {
            return $this->forbidden();
        }

        return response()->json([
            'success' => true,
            'task' => $careTask->load([
                'admission:id,patient_id,status',
                'clinicalInstruction:id,title,description,status',
                'assignedNurse:id,first_name,last_name,email,role,status',
                'createdBy:id,first_name,last_name',
                'completedBy:id,first_name,last_name',
                'medicationRecords',
                'vitalSigns',
            ]),
        ]);
    }

    public function update(Request $request, CareTask $careTask)
    {
        if (!$this->canAccessTask($request, $careTask)) {
            return $this->forbidden();
        }

        if (in_array($careTask->status, ['completed', 'cancelled'], true)) {
            return $this->invalidTransition();
        }

        $data = $request->validate([
            'assigned_nurse_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', 'nurse')
                    ->where('status', 'active')
                    ->whereNull('deleted_at'),
            ],
            'title' => 'sometimes|required|string|max:200',
            'description' => 'sometimes|nullable|string',
            'priority' => 'sometimes|required|in:low,medium,high,urgent',
            'scheduled_at' => 'sometimes|required|date',
        ]);

        if (
            $request->user()->role === 'nurse'
            && isset($data['assigned_nurse_id'])
            && (int) $data['assigned_nurse_id'] !== (int) $request->user()->id
        ) {
            return $this->forbidden();
        }

        $careTask->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Care task updated successfully.',
            'task' => $careTask->fresh()->load(
                'assignedNurse:id,first_name,last_name,role'
            ),
        ]);
    }

    public function start(Request $request, CareTask $careTask)
    {
        return DB::transaction(function () use ($request, $careTask) {
            $careTask = CareTask::lockForUpdate()->findOrFail($careTask->id);
            if (!$this->canAccessTask($request, $careTask)) {
                return $this->forbidden();
            }

            if (!$careTask->admission()->where('status', 'admitted')->exists()) {
                return $this->invalidTransition();
            }

            if ($careTask->status !== 'pending') {
                return $this->invalidTransition();
            }

            $careTask->update(['status' => 'in_progress']);

            return response()->json([
                'success' => true,
                'message' => 'Care task started.',
                'task' => $careTask->fresh(),
            ]);
        });
    }

    public function complete(Request $request, CareTask $careTask)
    {
        return DB::transaction(function () use ($request, $careTask) {
            $careTask = CareTask::lockForUpdate()->findOrFail($careTask->id);
            if (!$this->canAccessTask($request, $careTask)) {
                return $this->forbidden();
            }

            if (!$careTask->admission()->where('status', 'admitted')->exists()) {
                return $this->invalidTransition();
            }

            $data = $request->validate([
                'completion_notes' => 'nullable|string',
            ]);

            if (!in_array($careTask->status, ['pending', 'in_progress'], true)) {
                return $this->invalidTransition();
            }

            $careTask->update([
                'status' => 'completed',
                'completed_by' => $request->user()->id,
                'completed_at' => now(),
                'completion_notes' => $data['completion_notes'] ?? null,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Care task completed.',
                'task' => $careTask->fresh(),
            ]);
        });
    }

    public function cancel(Request $request, CareTask $careTask)
    {
        return DB::transaction(function () use ($request, $careTask) {
            $careTask = CareTask::lockForUpdate()->findOrFail($careTask->id);
            if (!$this->canAccessTask($request, $careTask)) {
                return $this->forbidden();
            }

            if (!in_array($careTask->status, ['pending', 'in_progress'], true)) {
                return $this->invalidTransition();
            }

            $careTask->update(['status' => 'cancelled']);

            return response()->json([
                'success' => true,
                'message' => 'Care task cancelled.',
                'task' => $careTask->fresh(),
            ]);
        });
    }

    public function destroy(Request $request, CareTask $careTask)
    {
        return $this->cancel($request, $careTask);
    }

    private function canAccessTask(Request $request, CareTask $careTask): bool
    {
        if ($request->user()->role === 'nurse') {
            \App\Services\NursingAccess::requireAccess($request->user(), $careTask->admission);
        }
        return $request->user()->role === 'admin'
            || (
                $request->user()->role === 'nurse'
                && (int) $careTask->assigned_nurse_id === (int) $request->user()->id
            );
    }

    private function forbidden()
    {
        return response()->json([
            'success' => false,
            'message' => 'You do not have access to this care task.',
        ], 403);
    }

    private function invalidTransition()
    {
        return response()->json([
            'success' => false,
            'message' => 'This care task cannot move to that status.',
        ], 409);
    }
}
