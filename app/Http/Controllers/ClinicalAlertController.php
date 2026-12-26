<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\ClinicalAlert;
use App\Models\VitalSign;
use Illuminate\Http\Request;

class ClinicalAlertController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'patient_id' => 'nullable|integer|exists:patients,id',
            'admission_id' => 'nullable|integer|exists:admissions,id',
            'status' => 'nullable|in:open,acknowledged,resolved,cancelled',
            'severity' => 'nullable|in:low,medium,high,urgent',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = ClinicalAlert::query()->with([
            'patient:id,first_name,last_name,medical_record_number',
            'admission:id,patient_id,doctor_id,status',
            'vitalSign:id,vital_type_id,value,secondary_value,unit,measured_at',
            'acknowledgedBy:id,first_name,last_name',
            'resolvedBy:id,first_name,last_name',
        ]);

        foreach (['patient_id', 'admission_id', 'status', 'severity'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        if ($request->user()->role === 'doctor') {
            $query->whereHas('admission', function ($admissionQuery) use ($request) {
                $admissionQuery->where('doctor_id', $request->user()->id);
            });
        } elseif ($request->user()->role === 'nurse') {
            $query->whereHas('admission.careTasks', function ($taskQuery) use ($request) {
                $taskQuery->where('assigned_nurse_id', $request->user()->id);
            });
        }

        return response()->json([
            'success' => true,
            'clinical_alerts' => $query->latest('triggered_at')
                ->paginate($filters['per_page'] ?? 15)->withQueryString(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'admission_id' => 'nullable|integer|exists:admissions,id',
            'patient_id' => 'required_without:admission_id|integer|exists:patients,id',
            'vital_sign_id' => 'nullable|integer|exists:vital_signs,id',
            'alert_code' => 'required|string|max:100',
            'title' => 'required|string|max:200',
            'description' => 'nullable|string',
            'severity' => 'required|in:low,medium,high,urgent',
            'triggered_at' => 'nullable|date',
        ]);

        $admission = isset($data['admission_id'])
            ? Admission::findOrFail($data['admission_id'])
            : null;

        if ($admission && !$this->canManageAdmission($request, $admission)) {
            return $this->forbidden();
        }

        if ($admission && isset($data['patient_id'])
            && (int) $data['patient_id'] !== (int) $admission->patient_id) {
            return response()->json(['success' => false, 'message' => 'The admission must belong to the selected patient.'], 422);
        }

        if (!$admission && $request->user()->role !== 'admin') {
            return $this->forbidden();
        }

        if (!empty($data['vital_sign_id'])) {
            $vital = VitalSign::findOrFail($data['vital_sign_id']);
            if (!$admission || (int) $vital->admission_id !== (int) $admission->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'The vital sign must belong to the selected admission.',
                ], 422);
            }
        }

        $alert = ClinicalAlert::create([
            ...$data,
            'patient_id' => $admission?->patient_id ?? $data['patient_id'],
            'triggered_at' => $data['triggered_at'] ?? now(),
            'status' => 'open',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Clinical alert recorded for staff review.',
            'clinical_alert' => $alert->load(['patient:id,first_name,last_name', 'admission:id,patient_id,status']),
        ], 201);
    }

    public function show(Request $request, ClinicalAlert $clinicalAlert)
    {
        if (!$this->canViewAlert($request, $clinicalAlert)) {
            return $this->forbidden();
        }

        return response()->json([
            'success' => true,
            'clinical_alert' => $clinicalAlert->load([
                'patient:id,first_name,last_name,medical_record_number',
                'admission:id,patient_id,doctor_id,status',
                'vitalSign:id,vital_type_id,value,secondary_value,unit,measured_at',
                'acknowledgedBy:id,first_name,last_name',
                'resolvedBy:id,first_name,last_name',
            ]),
        ]);
    }

    public function acknowledge(Request $request, ClinicalAlert $clinicalAlert)
    {
        if (!$this->canViewAlert($request, $clinicalAlert)) {
            return $this->forbidden();
        }

        if ($clinicalAlert->status !== 'open') {
            return $this->invalidTransition();
        }

        $clinicalAlert->update([
            'status' => 'acknowledged',
            'acknowledged_by' => $request->user()->id,
            'acknowledged_at' => now(),
        ]);

        return response()->json(['success' => true, 'clinical_alert' => $clinicalAlert->fresh()]);
    }

    public function resolve(Request $request, ClinicalAlert $clinicalAlert)
    {
        if (!$this->canViewAlert($request, $clinicalAlert)) {
            return $this->forbidden();
        }

        if (!in_array($clinicalAlert->status, ['open', 'acknowledged'], true)) {
            return $this->invalidTransition();
        }

        $data = $request->validate(['resolution_notes' => 'nullable|string']);
        $clinicalAlert->update([
            'status' => 'resolved',
            'resolved_by' => $request->user()->id,
            'resolved_at' => now(),
            'resolution_notes' => $data['resolution_notes'] ?? null,
        ]);

        return response()->json(['success' => true, 'clinical_alert' => $clinicalAlert->fresh()]);
    }

    public function cancel(Request $request, ClinicalAlert $clinicalAlert)
    {
        if (!$this->canManageAlert($request, $clinicalAlert)) {
            return $this->forbidden();
        }

        if (in_array($clinicalAlert->status, ['resolved', 'cancelled'], true)) {
            return $this->invalidTransition();
        }

        $clinicalAlert->update(['status' => 'cancelled']);
        return response()->json(['success' => true, 'clinical_alert' => $clinicalAlert->fresh()]);
    }

    private function canViewAlert(Request $request, ClinicalAlert $alert): bool
    {
        if ($request->user()->role === 'admin') {
            return true;
        }

        if ($alert->admission_id === null) {
            return false;
        }

        $admission = $alert->admission;
        if ($request->user()->role === 'doctor') {
            return (int) $admission->doctor_id === (int) $request->user()->id;
        }

        return $request->user()->role === 'nurse'
            && $admission->careTasks()
                ->where('assigned_nurse_id', $request->user()->id)
                ->exists();
    }

    private function canManageAlert(Request $request, ClinicalAlert $alert): bool
    {
        return $request->user()->role === 'admin'
            || ($request->user()->role === 'doctor' && $this->canViewAlert($request, $alert));
    }

    private function canManageAdmission(Request $request, Admission $admission): bool
    {
        return $request->user()->role === 'admin'
            || ($request->user()->role === 'doctor'
                && (int) $admission->doctor_id === (int) $request->user()->id);
    }

    private function forbidden()
    {
        return response()->json(['success' => false, 'message' => 'You do not have access to this clinical alert.'], 403);
    }

    private function invalidTransition()
    {
        return response()->json(['success' => false, 'message' => 'This alert cannot move to that status.'], 409);
    }
}
