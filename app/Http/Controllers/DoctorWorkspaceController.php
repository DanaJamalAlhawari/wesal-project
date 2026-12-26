<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\FollowUpReading;
use App\Models\FollowUpRequest;
use App\Models\HospitalMedicationDose;
use App\Models\VitalSign;
use Illuminate\Http\Request;

class DoctorWorkspaceController extends Controller
{
    private function requests(Request $request)
    {
        return FollowUpRequest::whereHas('admission', fn ($q) => $q->where('doctor_id', $request->user()->id)->whereHas('patient'));
    }

    public function overview(Request $request)
    {
        $stays = Admission::where('doctor_id', $request->user()->id)->whereHas('patient');
        $inside = (clone $stays)->where('status', 'admitted');
        $home = (clone $stays)->where('status', 'discharged')->whereNotIn('patient_id', (clone $inside)->select('patient_id'));
        $due = HospitalMedicationDose::where('status', 'pending')->where('scheduled_at', '<=', now())
            ->whereHas('admission', fn ($q) => $q->where('doctor_id', $request->user()->id)->where('status', 'admitted')->whereHas('patient'));
        $clinic = $this->requests($request)->where('type', 'clinic')->where('status', 'active');
        return response()->json([
            'stats' => [
                'hospital' => (clone $inside)->distinct()->count('patient_id'),
                'discharged' => $home->distinct()->count('patient_id'),
                'today_clinics' => (clone $clinic)->whereDate('scheduled_at', today())->count(),
                'active_requests' => $this->requests($request)->where('status', 'active')->count(),
                'due_doses' => (clone $due)->count(),
            ],
            'due_doses' => $due->with('admission.patient:id,first_name,last_name')->oldest('scheduled_at')->limit(8)->get(),
            'next_clinics' => $clinic->where('scheduled_at', '>=', now())->with('admission.patient:id,first_name,last_name')
                ->oldest('scheduled_at')->limit(8)->get(),
            'updated_at' => now()->toIso8601String(),
        ]);
    }

    public function queue(Request $request)
    {
        $filters = $request->validate([
            'view' => 'required|in:appointments,requests', 'q' => 'nullable|string|max:100',
            'status' => 'nullable|in:active,closed',
            'type' => 'nullable|in:medication,clinic,lab,imaging,monitoring',
            'date_from' => 'nullable|date_format:Y-m-d', 'date_to' => 'nullable|date_format:Y-m-d|after_or_equal:date_from',
            'page' => 'sometimes|integer|min:1',
        ]);
        $query = $this->requests($request);
        if ($filters['view'] === 'appointments') $query->where('type', 'clinic');
        elseif (!empty($filters['type'])) $query->where('type', $filters['type']);
        if (!empty($filters['status'])) $query->where('status', $filters['status']);
        if (!empty($filters['q'])) {
            $search = '%'.$filters['q'].'%';
            $query->whereHas('admission.patient', fn ($q) => $q->where(fn ($p) => $p->where('first_name', 'like', $search)
                ->orWhere('last_name', 'like', $search)->orWhere('medical_record_number', 'like', $search)));
        }
        $date = $filters['view'] === 'appointments' ? 'scheduled_at' : 'created_at';
        if (!empty($filters['date_from'])) $query->whereDate($date, '>=', $filters['date_from']);
        if (!empty($filters['date_to'])) $query->whereDate($date, '<=', $filters['date_to']);
        $query->with('admission.patient:id,first_name,last_name,medical_record_number');
        $query->with('vitalType');
        return response()->json(['items' => $query->orderBy($date, $filters['view'] === 'appointments' ? 'asc' : 'desc')->orderByDesc('id')->paginate(15)]);
    }

    public function readings(Request $request)
    {
        $filters = $request->validate(['source' => 'required|in:home,hospital', 'q' => 'nullable|string|max:100', 'page' => 'sometimes|integer|min:1']);
        $home = $filters['source'] === 'home';
        $query = $home ? FollowUpReading::query() : VitalSign::query();
        $admission = $home ? 'followUpRequest.admission' : 'admission';
        $query->whereHas($admission, fn ($q) => $q->where('doctor_id', $request->user()->id)->whereHas('patient'));
        if (!empty($filters['q'])) {
            $query->whereHas($admission.'.patient', fn ($q) => $q->where(fn ($p) => $p
                ->where('first_name', 'like', '%'.$filters['q'].'%')->orWhere('last_name', 'like', '%'.$filters['q'].'%')
                ->orWhere('medical_record_number', 'like', '%'.$filters['q'].'%')));
        }
        $query->with($admission.'.patient:id,first_name,last_name,medical_record_number', 'recordedBy:id,first_name,last_name');
        if ($home) $query->with('familyMember:id,name', 'followUpRequest.vitalType');
        else $query->with('vitalType');
        $items = $query->latest('measured_at')->orderByDesc('id')->paginate(15);
        $items->through(function ($reading) use ($home) {
            $stay = $home ? $reading->followUpRequest->admission : $reading->admission;
            $vital = $home ? $reading->followUpRequest->vitalType : $reading->vitalType;
            return ['id' => $reading->id, 'admission_id' => $stay->id, 'patient' => $stay->patient,
                'measurement' => $vital?->label_ar ?? ($home ? $reading->followUpRequest->title : $reading->vital_type),
                'value' => $reading->value, 'secondary_value' => $reading->secondary_value, 'unit' => $reading->unit,
                'measured_at' => $reading->measured_at, 'notes' => $reading->notes,
                'author' => ($home ? $reading->familyMember?->name : null) ?? trim(($reading->recordedBy?->first_name ?? '').' '.($reading->recordedBy?->last_name ?? ''))];
        });
        return response()->json(['items' => $items]);
    }
}
