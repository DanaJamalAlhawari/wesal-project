<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\FamilyMember;
use App\Models\FollowUpRequest;
use App\Models\FollowUpReading;
use App\Models\VitalType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FollowUpController extends Controller
{
    public function doctorIndex(Request $request)
    {
        $request->validate(['admission_id' => 'sometimes|integer|min:1', 'type' => 'sometimes|in:medication,clinic,lab,imaging,monitoring']);
        return response()->json(['requests' => FollowUpRequest::whereHas('admission',
            fn ($q) => $q->where('doctor_id', $request->user()->id))
            ->when($request->filled('admission_id'), fn ($q) => $q->where('admission_id', $request->integer('admission_id')))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->input('type')))
            ->with('admission.patient:id,first_name,last_name', 'vitalType')->latest('id')->paginate(30)]);
    }

    private function data(Request $request, ?FollowUpRequest $existing = null): array
    {
        // An unchanged historical date must not block correction of the request's text.
        $sameAppointment = $existing?->scheduled_at && is_string($request->input('scheduled_at'))
            && strtotime($request->input('scheduled_at')) === $existing->scheduled_at->getTimestamp();
        $sameStart = $existing?->starts_on && $request->input('starts_on') === $existing->starts_on->toDateString();
        return $request->validate([
            'admission_id' => 'required|integer|exists:admissions,id',
            'type' => 'required|in:medication,clinic,lab,imaging,monitoring',
            'title' => 'required|string|max:200',
            'instructions' => 'required|string|max:5000',
            'dosage' => 'exclude_unless:type,medication|required|string|max:100',
            'frequency' => 'exclude_unless:type,medication,monitoring|required|string|max:200',
            'medication_duration' => 'exclude_unless:type,medication|nullable|string|max:200',
            'body_site' => 'exclude_unless:type,imaging|required|string|max:200',
            'preparation' => 'exclude_unless:type,lab,imaging|nullable|string|max:2000',
            'scheduled_at' => 'exclude_unless:type,clinic|required|date'.($sameAppointment && $existing->type === 'clinic' ? '' : '|after_or_equal:today'),
            'vital_type_id' => 'exclude_unless:type,monitoring|required|integer|exists:vital_types,id',
            'unit' => 'exclude_unless:type,monitoring|required|string|max:30',
            'starts_on' => 'exclude_unless:type,monitoring|required|date_format:Y-m-d'.($sameStart && $existing->type === 'monitoring' ? '' : '|after_or_equal:today'),
            'ends_on' => 'exclude_unless:type,monitoring|required|date_format:Y-m-d|after_or_equal:starts_on',
        ], [
            'starts_on.required' => 'حددي تاريخ بداية متابعة العلامات الحيوية.',
            'starts_on.date_format' => 'تاريخ بداية المتابعة غير صالح؛ استخدمي سنة وشهرًا ويومًا صحيحين.',
            'starts_on.after_or_equal' => 'بداية المتابعة يجب أن تكون اليوم أو بعده.',
            'ends_on.required' => 'حددي تاريخ نهاية متابعة العلامات الحيوية.',
            'ends_on.date_format' => 'تاريخ نهاية المتابعة غير صالح؛ استخدمي سنة وشهرًا ويومًا صحيحين.',
            'ends_on.after_or_equal' => 'نهاية المتابعة يجب ألا تسبق بدايتها.',
            'scheduled_at.required' => 'حددي موعد العيادة.',
            'scheduled_at.date' => 'موعد العيادة غير صالح؛ اختاري تاريخًا ووقتًا صحيحين.',
            'scheduled_at.after_or_equal' => 'تاريخ الموعد يجب أن يكون اليوم أو بعده.',
            'body_site.required' => 'حددي الجزء المطلوب تصويره.',
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->data($request);
        return DB::transaction(function () use ($request, $data) {
            $admission = Admission::lockForUpdate()->findOrFail($data['admission_id']);
            $this->authorizeAdmission($request, $admission);
            $this->validateVitalType($data);
            $item = FollowUpRequest::create([...$data, 'doctor_id' => $request->user()->id, 'status' => 'active']);
            return response()->json(['request' => $item], 201);
        });
    }

    public function show(Request $request, FollowUpRequest $followUpRequest)
    {
        $this->requireDoctor($request, $followUpRequest);
        return response()->json(['request' => $followUpRequest->load('vitalType', 'admission.patient:id,first_name,last_name')->loadCount('readings')]);
    }

    public function update(Request $request, FollowUpRequest $followUpRequest)
    {
        $this->requireDoctor($request, $followUpRequest);
        return DB::transaction(function () use ($request, $followUpRequest) {
            $admission = Admission::lockForUpdate()->findOrFail($followUpRequest->admission_id);
            $this->authorizeAdmission($request, $admission);
            $item = FollowUpRequest::lockForUpdate()->findOrFail($followUpRequest->id);
            abort_unless((int) $request->input('admission_id') === (int) $item->admission_id, 422, 'لا يمكن نقل الطلب إلى مريض آخر.');
            $data = $this->data($request, $item);
            $this->validateVitalType($data);
            if ($item->readings()->exists()) {
                abort_if($data['type'] !== $item->type || (int) ($data['vital_type_id'] ?? 0) !== (int) $item->vital_type_id
                    || ($data['unit'] ?? null) !== $item->unit, 409, 'توجد قراءات محفوظة؛ لا يمكن تغيير نوع الطلب أو العلامة الحيوية أو وحدتها. أنشئي طلبًا جديدًا للقياس المختلف.');
            }
            // Clear details belonging to the previous type; retain status, author and readings.
            $item->update([...array_fill_keys(['dosage', 'frequency', 'medication_duration', 'body_site',
                'preparation', 'scheduled_at', 'vital_type_id', 'unit', 'starts_on', 'ends_on'], null), ...$data]);
            return response()->json(['request' => $item->fresh()->load('vitalType')]);
        });
    }

    private function authorizeAdmission(Request $request, Admission $admission): void
    {
        abort_unless((int) $admission->doctor_id === (int) $request->user()->id, 403);
        abort_unless(in_array($admission->status, ['admitted', 'discharged'], true), 409);
    }

    private function validateVitalType(array $data): void
    {
        if (isset($data['vital_type_id'])) {
            abort_unless(VitalType::whereKey($data['vital_type_id'])->where('is_active', true)->exists(), 422, 'Vital type is inactive.');
        }
    }

    public function close(Request $request, FollowUpRequest $followUpRequest)
    {
        $this->requireDoctor($request, $followUpRequest);
        abort_unless($followUpRequest->status === 'active', 409, 'This request is already closed.');
        $followUpRequest->update(['status' => 'closed']);
        return response()->json(['request' => $followUpRequest->fresh()]);
    }

    public function patientIndex(Request $request)
    {
        $patientId = $this->patientId($request);
        return response()->json(['requests' => FollowUpRequest::whereHas('admission', fn ($q) =>
            $q->where('patient_id', $patientId)->where('status', 'discharged'))
            ->with('vitalType')->latest('id')->paginate(30)]);
    }

    public function readings(Request $request, FollowUpRequest $followUpRequest)
    {
        if ($request->user() instanceof FamilyMember || $request->user()->role === 'patient') {
            $this->requirePatient($request, $followUpRequest);
        } else {
            $this->requireDoctor($request, $followUpRequest);
        }
        return response()->json(['readings' => $followUpRequest->readings()
            ->with('familyMember:id,name', 'recordedBy:id,first_name,last_name')
            ->latest('measured_at')->paginate(30)]);
    }

    public function record(Request $request, FollowUpRequest $followUpRequest)
    {
        return DB::transaction(function () use ($request, $followUpRequest) {
            $item = FollowUpRequest::lockForUpdate()->findOrFail($followUpRequest->id);
            $this->requirePatient($request, $item);
            abort_unless($item->type === 'monitoring' && $item->status === 'active', 409, 'No active monitoring request.');
            abort_if($item->starts_on?->gt(today()) || $item->ends_on?->lt(today()), 409, 'Monitoring is outside the requested dates.');
            $data = $request->validate([
                'value' => 'required|numeric|min:0|max:9999999.999',
                'secondary_value' => 'nullable|numeric|min:0|max:9999999.999',
                'measured_at' => 'required|date|before_or_equal:now',
                'notes' => 'nullable|string|max:2000',
            ]);
            $measured = \Illuminate\Support\Carbon::parse($data['measured_at']);
            abort_unless($item->admission->discharge_date !== null, 409, 'The admission has no recorded discharge date.');
            abort_if($measured->lt($item->created_at)
                || $measured->lt($item->admission->discharge_date)
                || ($item->starts_on && $measured->lt($item->starts_on))
                || ($item->ends_on && $measured->gt($item->ends_on->copy()->endOfDay())), 422, 'Measurement time is outside the follow-up period.');
            $twoValues = $item->vitalType->code === 'blood_pressure' || $item->vitalType->supports_secondary_value;
            abort_if($twoValues !== isset($data['secondary_value']), 422, 'This vital type requires a different number of values.');
            $data = \App\Services\VitalMeasurements::validate($item->vitalType, [...$data, 'unit'=>$item->unit]);
            $family = $request->user() instanceof FamilyMember;
            $reading = FollowUpReading::create([
                ...$data, 'follow_up_request_id' => $item->id,
                'family_member_id' => $family ? $request->user()->id : null,
                'recorded_by' => $family ? null : $request->user()->id,
            ]);
            return response()->json(['reading' => $reading], 201);
        });
    }

    private function requireDoctor(Request $request, FollowUpRequest $item): void
    {
        abort_unless($item->admission()->where('doctor_id', $request->user()->id)->exists(), 403);
    }

    private function patientId(Request $request): int
    {
        if ($request->user() instanceof FamilyMember) {
            abort_unless($request->user()->hasValidAccess(), 403);
            return $request->user()->patient_id;
        }
        abort_unless($request->user()->role === 'patient', 403);
        return $request->user()->patient()->firstOrFail()->id;
    }

    private function requirePatient(Request $request, FollowUpRequest $item): void
    {
        abort_unless($item->admission()->where('patient_id', $this->patientId($request))
            ->where('status', 'discharged')->exists(), 403);
    }
}
