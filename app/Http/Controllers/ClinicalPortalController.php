<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\DischargePlan;
use Illuminate\Http\Request;

class ClinicalPortalController extends Controller
{
    public function patients(Request $request)
    {
        $patients = Patient::query()->whereHas('admissions', function ($query) use ($request) {
            $this->scopeAdmissions($query, $request);
        })->select('id', 'first_name', 'last_name', 'medical_record_number')->paginate(15);

        return response()->json(['success' => true, 'patients' => $patients]);
    }

    public function showPatient(Request $request, Patient $patient)
    {
        $query = $patient->admissions();
        $this->scopeAdmissions($query, $request);
        abort_unless($query->exists(), 403);

        return response()->json(['success' => true, 'patient' => $patient->only([
            'id', 'first_name', 'last_name', 'medical_record_number', 'date_of_birth',
            'gender', 'blood_type', 'medical_history', 'allergies',
        ])]);
    }

    public function admissions(Request $request)
    {
        $query = Admission::query();
        $this->scopeAdmissions($query, $request);
        return response()->json(['success' => true, 'admissions' => $query
            ->with('patient:id,first_name,last_name,medical_record_number', 'room:id,room_number')
            ->latest('admission_date')->paginate(15)]);
    }

    public function appointments(Request $request)
    {
        $query = Appointment::query();
        if ($request->user()->role === 'doctor') {
            $query->where('doctor_id', $request->user()->id);
        } else {
            $query->whereHas('admission.careTasks', fn ($q) =>
                $q->where('assigned_nurse_id', $request->user()->id));
        }

        return response()->json(['success' => true, 'appointments' => $query
            ->with('patient:id,first_name,last_name')->orderByDesc('scheduled_at')->paginate(15)]);
    }

    public function completeAppointment(Request $request, Appointment $appointment)
    {
        abort_unless((int) $appointment->doctor_id === (int) $request->user()->id, 403);
        abort_unless($appointment->status === 'scheduled', 409, 'Only scheduled appointments can be completed.');
        $data = $request->validate(['notes' => 'nullable|string|max:5000']);
        $appointment->update(['status' => 'completed', 'notes' => $data['notes'] ?? $appointment->notes]);
        return response()->json(['success' => true, 'appointment' => $appointment->fresh()]);
    }

    private function scopeAdmissions($query, Request $request): void
    {
        if ($request->user()->role === 'doctor') {
            $query->where('doctor_id', $request->user()->id);
        } else {
            $query->whereHas('careTasks', fn ($q) =>
                $q->where('assigned_nurse_id', $request->user()->id));
        }
    }

    public function dischargePlans(Request $request)
    {
        return response()->json(['success' => true, 'discharge_plans' => DischargePlan::query()
            ->whereHas('admission', fn ($q) => $q->where('doctor_id', $request->user()->id))
            ->latest('id')->paginate(15)]);
    }

    public function showDischargePlan(Request $request, DischargePlan $dischargePlan)
    {
        abort_unless($dischargePlan->admission()->where('doctor_id', $request->user()->id)->exists(), 403);
        return response()->json(['success' => true, 'discharge_plan' => $dischargePlan]);
    }
}
