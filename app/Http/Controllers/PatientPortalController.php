<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\PatientCaregiver;
use App\Models\DischargePlan;
use App\Models\HomeCareTask;
use App\Models\ClinicalInstruction;
use App\Models\VitalSign;
use App\Models\MedicationRecord;
use App\Models\FamilyMember;
use Illuminate\Http\Request;

class PatientPortalController extends Controller
{
    // Return only patients linked to the current account.
    public function index(Request $request)
    {
        $query = Patient::query();
        if ($request->user()->role === 'patient') {
            $query->where('user_id', $request->user()->id);
        } else {
            $query->whereHas('caregiverLinks', function ($links) use ($request) {
                $this->validLinks($links, $request->user()->id);
            });
        }

        return response()->json(['success' => true, 'patients' => $query
            ->select('id', 'first_name', 'last_name')->paginate(15)]);
    }

    public function show(Request $request, Patient $patient)
    {
        $this->requireAccess($request, $patient, 'basic');
        return response()->json(['success' => true, 'patient' => $patient->only([
            'id', 'first_name', 'last_name', 'date_of_birth', 'gender',
        ])]);
    }

    public function appointments(Request $request, Patient $patient)
    {
        $this->requireAccess($request, $patient, 'limited');
        return response()->json(['success' => true, 'appointments' => $patient->appointments()
            ->select('id', 'patient_id', 'title', 'appointment_type', 'scheduled_at', 'duration_minutes', 'status')
            ->orderByDesc('scheduled_at')->paginate(15)]);
    }

    public function dischargePlans(Request $request, Patient $patient)
    {
        $this->requireAccess($request, $patient, 'limited');
        return response()->json(['success' => true, 'discharge_plans' => DischargePlan::query()
            ->whereHas('admission', fn ($q) => $q->where('patient_id', $patient->id))
            ->where('status', 'approved')
            ->select('id', 'admission_id', 'discharge_instructions', 'home_care_instructions', 'follow_up_notes', 'planned_discharge_date')
            ->latest('id')->paginate(15)]);
    }

    public function tasks(Request $request, Patient $patient)
    {
        $this->requireAccess($request, $patient, 'limited');
        return response()->json(['success' => true, 'home_care_tasks' => HomeCareTask::query()
            ->whereHas('careGroup', fn ($q) => $q->where('patient_id', $patient->id)->where('is_active', true))
            ->select('id', 'care_group_id', 'assigned_member_id', 'title', 'description', 'status', 'priority', 'scheduled_at', 'completed_at')
            ->orderByDesc('scheduled_at')->paginate(15)]);
    }

    public function instructions(Request $request, Patient $patient)
    {
        $this->requireAccess($request, $patient, 'full');
        $visibility = $request->user()->role === 'patient' ? 'visible_to_patient' : 'visible_to_family';
        return response()->json(['success' => true, 'instructions' => ClinicalInstruction::query()
            ->whereHas('admission', fn ($q) => $q->where('patient_id', $patient->id))
            ->where($visibility, true)->where('status', '!=', 'cancelled')
            ->select('id', 'title', 'description', 'priority', 'status', 'issued_at', 'due_at')
            ->latest('issued_at')->paginate(15)]);
    }

    public function vitals(Request $request, Patient $patient)
    {
        $this->requireAccess($request, $patient, 'full');
        return response()->json(['success' => true, 'vital_signs' => VitalSign::query()
            ->whereHas('admission', fn ($q) => $q->where('patient_id', $patient->id))
            ->with('measurementType:id,label_ar', 'recordedBy:id,first_name,last_name')
            ->select('id', 'vital_type_id', 'recorded_by', 'vital_type', 'value', 'secondary_value', 'unit', 'measured_at', 'nursing_round', 'nursing_shift_code', 'nursing_shift_date')
            ->latest('measured_at')->paginate(15)]);
    }

    public function medications(Request $request, Patient $patient)
    {
        $this->requireAccess($request, $patient, 'full');
        return response()->json(['success' => true, 'medication_records' => MedicationRecord::query()
            ->whereHas('admission', fn ($q) => $q->where('patient_id', $patient->id))
            ->select('id', 'medication_name', 'dosage', 'dosage_unit', 'administration_route', 'administered_at')
            ->latest('administered_at')->paginate(15)]);
    }

    private function requireAccess(Request $request, Patient $patient, string $required): void
    {
        if ($request->user() instanceof FamilyMember) {
            abort_unless($request->user()->hasValidAccess()
                && (int) $request->user()->patient_id === (int) $patient->id, 403);
            return;
        }

        if ($request->user()->role === 'patient') {
            abort_unless((int) $patient->user_id === (int) $request->user()->id, 403);
            return;
        }

        abort_unless($request->user()->role === 'caregiver', 403);
        $link = PatientCaregiver::query()->where('patient_id', $patient->id);
        $this->validLinks($link, $request->user()->id);
        $link = $link->first();
        $levels = ['basic' => 1, 'limited' => 2, 'full' => 3];
        abort_unless($link && ($levels[$link->access_level] ?? 0) >= $levels[$required], 403);
    }

    private function validLinks($query, int $userId): void
    {
        $query->where('caregiver_id', $userId)->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('valid_from')->orWhere('valid_from', '<=', now()))
            ->where(fn ($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>=', now()));
    }
}
