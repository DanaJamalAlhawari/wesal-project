<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\DischargePlan;
use Illuminate\Http\Request;

class ClinicalPortalController extends Controller
{
    public function doctorDashboard(Request $request)
    {
        $request->validate(['hospital_page' => 'sometimes|integer|min:1', 'discharged_page' => 'sometimes|integer|min:1', 'q' => 'nullable|string|max:100']);
        $base = Admission::where('doctor_id', $request->user()->id)->whereHas('patient');
        if ($request->filled('q')) {
            $words = preg_split('/\s+/u', trim($request->input('q')));
            $base->whereHas('patient', function ($query) use ($words) {
                foreach ($words as $word) $query->where(fn ($q) => $q->where('first_name', 'like', '%'.$word.'%')
                    ->orWhere('last_name', 'like', '%'.$word.'%')->orWhere('medical_record_number', 'like', '%'.$word.'%'));
            });
        }
        $current = (clone $base)->where('status', 'admitted');
        $hospital = (clone $current)->whereIn('id', (clone $current)->selectRaw('MAX(id)')->groupBy('patient_id'));
        $discharged = (clone $base)->where('status', 'discharged')
            ->whereNotIn('patient_id', (clone $current)->select('patient_id'))
            ->whereIn('id', (clone $base)->where('status', 'discharged')->selectRaw('MAX(id)')->groupBy('patient_id'));
        $relations = ['patient:id,first_name,last_name,medical_record_number', 'room:id,room_number'];
        return response()->json([
            'hospital' => $hospital->with($relations)->latest('admission_date')->orderByDesc('id')->paginate(15, ['*'], 'hospital_page'),
            'discharged' => $discharged->with($relations)->latest('discharge_date')->orderByDesc('id')->paginate(15, ['*'], 'discharged_page'),
        ]);
    }

    public function doctorAdmission(Request $request, Admission $admission)
    {
        abort_unless((int) $admission->doctor_id === (int) $request->user()->id, 403);
        abort_unless(in_array($admission->status, ['admitted', 'discharged'], true), 409);
        $admission->load('patient', 'room:id,room_number');
        abort_unless($admission->patient, 404);
        return response()->json(['stays' => Admission::where('doctor_id', $request->user()->id)->where('patient_id', $admission->patient_id)
            ->whereIn('status', ['admitted','discharged'])->latest('id')->get(['id','status','admission_date','discharge_date']), 'admission' => [
            ...$admission->only(['id', 'patient_id', 'status', 'admission_date', 'discharge_date', 'admission_reason', 'diagnosis']),
            'patient' => $admission->patient->only(['id', 'first_name', 'last_name', 'medical_record_number',
                'date_of_birth', 'gender', 'blood_type', 'medical_history', 'allergies']),
            'room' => $admission->room,
        ]]);
    }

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
            $query->whereHas('admission', fn ($q) => \App\Services\NursingAccess::scope($q, $request->user()));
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
            \App\Services\NursingAccess::scope($query, $request->user());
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
