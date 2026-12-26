<?php

namespace App\Http\Controllers;

use App\Models\ClinicalInstruction;
use App\Models\Admission;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClinicalInstructionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $filters = $request->validate([
            'admission_id' => 'nullable|integer|exists:admissions,id',
            'status' => 'nullable|in:pending,in_progress,completed,cancelled',
            'priority' => 'nullable|in:low,medium,high,urgent',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = ClinicalInstruction::query()->with([
            'admission:id,patient_id,status',
            'doctor:id,first_name,last_name,email',
        ]);

        if ($request->user()->role === 'doctor') {
            $query->whereHas('admission', fn ($q) => $q->where('doctor_id', $request->user()->id));
        }

        if ($request->user()->role === 'nurse') {
            $query->whereHas('careTasks', function ($taskQuery) use ($request) {
                $taskQuery->where('assigned_nurse_id', $request->user()->id);
            });
        }

        foreach (['admission_id', 'status', 'priority'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        return response()->json([
            'success' => true,
            'instructions' => $query->orderByDesc('issued_at')
                ->paginate($filters['per_page'] ?? 15)
                ->withQueryString(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function store(Request $request)
    {
        $rules = [
            'admission_id' => 'required|integer|exists:admissions,id',
            'title' => 'required|string|max:200',
            'description' => 'required|string',
            'priority' => 'sometimes|in:low,medium,high,urgent',
            'due_at' => 'nullable|date',
            'visible_to_patient' => 'sometimes|boolean',
            'visible_to_family' => 'sometimes|boolean',
        ];

        if ($request->user()->role === 'admin') {
            $rules['doctor_id'] = [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', 'doctor')
                    ->where('status', 'active')
                    ->whereNull('deleted_at'),
            ];
        }

        $data = $request->validate($rules);
        $admission = Admission::findOrFail($data['admission_id']);

        if ($request->user()->role === 'doctor'
            && (int) $admission->doctor_id !== (int) $request->user()->id) {
            return $this->forbidden();
        }

        if ($admission->status !== 'admitted') {
            return response()->json([
                'success' => false,
                'message' => 'An instruction can only be issued for an active admission.',
            ], 409);
        }

        $doctorId = $request->user()->role === 'doctor'
            ? $request->user()->id
            : $data['doctor_id'];

        if ((int) $admission->doctor_id !== (int) $doctorId) {
            return response()->json([
                'success' => false,
                'message' => 'The selected doctor must be the doctor assigned to this admission.',
            ], 422);
        }

        $instruction = ClinicalInstruction::create([
            'admission_id' => $admission->id,
            'doctor_id' => $doctorId,
            'title' => $data['title'],
            'description' => $data['description'],
            'priority' => $data['priority'] ?? 'medium',
            'status' => 'pending',
            'issued_at' => now(),
            'due_at' => $data['due_at'] ?? null,
            'visible_to_patient' => $data['visible_to_patient'] ?? false,
            'visible_to_family' => $data['visible_to_family'] ?? false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Clinical instruction created successfully.',
            'instruction' => $instruction->load([
                'admission:id,patient_id,status',
                'doctor:id,first_name,last_name,email',
            ]),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, ClinicalInstruction $clinicalInstruction)
    {
        if (!$this->canView($request, $clinicalInstruction)) {
            return $this->forbidden();
        }

        return response()->json([
            'success' => true,
            'instruction' => $clinicalInstruction->load([
                'admission:id,patient_id,status',
                'doctor:id,first_name,last_name,email',
                'careTasks',
                'medicationRecords',
            ]),
        ]);
    }

    public function update(Request $request, ClinicalInstruction $clinicalInstruction)
    {
        if (!$this->canEdit($request, $clinicalInstruction)) {
            return $this->forbidden();
        }

        if (in_array($clinicalInstruction->status, ['completed', 'cancelled'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Completed or cancelled instructions cannot be edited.',
            ], 409);
        }

        $data = $request->validate([
            'title' => 'sometimes|required|string|max:200',
            'description' => 'sometimes|required|string',
            'priority' => 'sometimes|required|in:low,medium,high,urgent',
            'due_at' => 'sometimes|nullable|date',
            'visible_to_patient' => 'sometimes|boolean',
            'visible_to_family' => 'sometimes|boolean',
        ]);

        $clinicalInstruction->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Clinical instruction updated successfully.',
            'instruction' => $clinicalInstruction->fresh(),
        ]);
    }

    public function destroy(Request $request, ClinicalInstruction $clinicalInstruction)
    {
        if (!$this->canEdit($request, $clinicalInstruction)) {
            return $this->forbidden();
        }

        if (in_array($clinicalInstruction->status, ['completed', 'cancelled'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'This instruction is already closed.',
            ], 409);
        }

        $clinicalInstruction->update(['status' => 'cancelled']);

        return response()->json([
            'success' => true,
            'message' => 'Clinical instruction cancelled.',
            'instruction' => $clinicalInstruction->fresh(),
        ]);
    }

    public function start(Request $request, ClinicalInstruction $clinicalInstruction)
    {
        if (!$this->canEdit($request, $clinicalInstruction)) {
            return $this->forbidden();
        }

        if ($clinicalInstruction->status !== 'pending') {
            return $this->invalidTransition();
        }

        $clinicalInstruction->update(['status' => 'in_progress']);

        return response()->json([
            'success' => true,
            'instruction' => $clinicalInstruction->fresh(),
        ]);
    }

    public function complete(Request $request, ClinicalInstruction $clinicalInstruction)
    {
        if (!$this->canEdit($request, $clinicalInstruction)) {
            return $this->forbidden();
        }

        if (!in_array($clinicalInstruction->status, ['pending', 'in_progress'], true)) {
            return $this->invalidTransition();
        }

        $clinicalInstruction->update(['status' => 'completed']);

        return response()->json([
            'success' => true,
            'instruction' => $clinicalInstruction->fresh(),
        ]);
    }

    private function canEdit(Request $request, ClinicalInstruction $instruction): bool
    {
        return $request->user()->role === 'admin'
            || (
                $request->user()->role === 'doctor'
                && (int) $instruction->doctor_id === (int) $request->user()->id
                && $instruction->admission()->where('doctor_id', $request->user()->id)->exists()
            );
    }

    private function canView(Request $request, ClinicalInstruction $instruction): bool
    {
        if (!$request->user()) {
            return false;
        }

        if ($request->user()->role === 'admin') {
            return true;
        }

        if ($request->user()->role === 'doctor') {
            return $instruction->admission()->where('doctor_id', $request->user()->id)->exists();
        }

        if ($request->user()->role === 'nurse') {
            return $instruction->careTasks()
                ->where('assigned_nurse_id', $request->user()->id)
                ->exists();
        }

        return false;
    }

    private function forbidden()
    {
        return response()->json([
            'success' => false,
            'message' => 'You do not have access to this instruction.',
        ], 403);
    }

    private function invalidTransition()
    {
        return response()->json([
            'success' => false,
            'message' => 'This instruction cannot move to that status.',
        ], 409);
    }
}
