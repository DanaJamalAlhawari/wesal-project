<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\FamilyMember;
use App\Models\FamilyNotification;
use App\Models\HospitalActivity;
use App\Models\HospitalMeal;
use App\Models\HospitalMedicationDose;
use App\Models\NurseShift;
use App\Services\NursingAccess;
use App\Services\NursingMeals;
use App\Services\HospitalActivityRecorder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NursingCareController extends Controller
{
    public function patients(Request $request)
    {
        $filters = $request->validate(['q'=>'nullable|string|max:100', 'page'=>'sometimes|integer|min:1', 'per_page'=>'sometimes|integer|min:1|max:100']);
        $query = Admission::query(); NursingAccess::scope($query, $request->user());
        if (!empty($filters['q'])) $query->whereHas('patient', function ($patient) use ($filters) {
            foreach (preg_split('/\s+/u',trim($filters['q'])) as $word) $patient->where(fn($q) => $q->where('first_name','like','%'.$word.'%')
                ->orWhere('last_name','like','%'.$word.'%')->orWhere('medical_record_number','like','%'.$word.'%'));
        });
        return response()->json(['admissions' => $query->with('patient:id,first_name,last_name,medical_record_number', 'room:id,room_number,department_id', 'room.department:id,name')
            ->latest('admission_date')->orderByDesc('id')->paginate($filters['per_page'] ?? 100),
            'shifts' => NurseShift::with('department:id,name')->where('nurse_id', $request->user()->id)->where('is_active', true)
                ->where('starts_at','<=',now())->where('ends_at','>',now())->whereHas('department',fn($q)=>$q->where('is_active',true))->orderBy('starts_at')->get(),
            'meal_context'=>NursingMeals::context()]);
    }

    public function details(Request $request, Admission $admission)
    {
        NursingAccess::requireAccess($request->user(), $admission);
        $mealContext = NursingMeals::context();
        return response()->json(['admission' => $admission->load('patient', 'room.department'),
            'doses' => HospitalMedicationDose::with('recorder:id,first_name,last_name')->where('admission_id', $admission->id)->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")->orderBy('scheduled_at')->paginate(50),
            'meals' => HospitalMeal::where('admission_id', $admission->id)->whereDate('meal_date', $mealContext['meal_date'])->get(),
            'meal_context' => $mealContext,
            'vital_rounds' => \App\Services\NursingRounds::summary($admission->id),
            'vitals' => $admission->vitalSigns()->with('vitalType', 'recordedBy:id,first_name,last_name')->latest('measured_at')->limit(20)->get()]);
    }

    public function orderDoses(Request $request)
    {
        $data = $request->validate([
            'admission_id' => 'required|integer|exists:admissions,id', 'medication_name' => 'required|string|max:200',
            'dosage' => 'required|string|max:100', 'instructions' => 'nullable|string|max:5000',
            'times' => 'required|array|min:1|max:100', 'times.*' => 'required|date|after_or_equal:now|distinct',
        ]);
        return DB::transaction(function () use ($request, $data) {
            $admission = Admission::lockForUpdate()->findOrFail($data['admission_id']);
            abort_unless((int) $admission->doctor_id === (int) $request->user()->id, 403);
            abort_unless($admission->status === 'admitted', 409);
            $doses = [];
            foreach ($data['times'] as $time) {
                $time = \Carbon\Carbon::parse($time)->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
                abort_if(HospitalMedicationDose::where('admission_id', $admission->id)->where('medication_name', $data['medication_name'])
                    ->where('dosage', $data['dosage'])->where('scheduled_at', $time)->where('status', '!=', 'cancelled')->exists(),
                    409, 'This exact medication dose is already scheduled.');
                $doses[] = HospitalMedicationDose::create([
                    'admission_id' => $admission->id, 'ordered_by' => $request->user()->id,
                    'medication_name' => $data['medication_name'], 'dosage' => $data['dosage'],
                    'instructions' => $data['instructions'] ?? null, 'scheduled_at' => $time, 'status' => 'pending',
                ]);
            }
            return response()->json(['doses' => $doses], 201);
        });
    }

    public function doctorDoses(Request $request, Admission $admission)
    {
        abort_unless((int) $admission->doctor_id === (int) $request->user()->id, 403);
        return response()->json(['doses' => HospitalMedicationDose::where('admission_id', $admission->id)->orderBy('scheduled_at')->paginate(50)]);
    }

    public function cancelDose(Request $request, HospitalMedicationDose $dose)
    {
        return DB::transaction(function () use ($request, $dose) {
            $dose = HospitalMedicationDose::lockForUpdate()->findOrFail($dose->id);
            abort_unless((int) $dose->admission->doctor_id === (int) $request->user()->id, 403);
            abort_unless($dose->status === 'pending', 409);
            $dose->update(['status' => 'cancelled']);
            return response()->json(['dose' => $dose]);
        });
    }

    public function checkDose(Request $request, HospitalMedicationDose $dose)
    {
        $data = $request->validate(['status' => 'required|in:given,not_given', 'notes' => 'nullable|required_if:status,not_given|string|max:2000']);
        return DB::transaction(function () use ($request, $dose, $data) {
            $admission = Admission::lockForUpdate()->findOrFail($dose->admission_id);
            $dose = HospitalMedicationDose::lockForUpdate()->findOrFail($dose->id);
            NursingAccess::requireAccess($request->user(), $admission);
            abort_unless($dose->status === 'pending', 409, 'This dose has already been recorded or cancelled.');
            abort_if($dose->scheduled_at->isFuture(), 409, 'The scheduled time for this dose has not arrived.');
            $dose->update([...$data, 'recorded_by' => $request->user()->id, 'recorded_at' => now()]);
            $message = ($data['status'] === 'given' ? 'تم إعطاء الدواء: ' : 'لم يتم إعطاء الدواء: ').$dose->medication_name.' — '.$dose->dosage
                .' — موعد الجرعة: '.$dose->scheduled_at->format('Y-m-d H:i P').' — رقم الجرعة: #'.$dose->id;
            HospitalActivityRecorder::record($dose->admission, $request->user()->id, 'medication_'.$data['status'], $message);
            return response()->json(['dose' => $dose->fresh()]);
        });
    }

    public function checkMeal(Request $request, Admission $admission)
    {
        $data = $request->validate(['meal' => 'required|in:breakfast,lunch,dinner', 'status' => 'required|in:eaten,not_eaten', 'notes' => 'nullable|string|max:2000']);
        return DB::transaction(function () use ($request, $admission, $data) {
            $admission = Admission::lockForUpdate()->findOrFail($admission->id);
            NursingAccess::requireAccess($request->user(), $admission);
            $context = NursingMeals::context();
            NursingMeals::requireMeal($data['meal'], $context);
            abort_if(HospitalMeal::where('admission_id', $admission->id)->whereDate('meal_date', $context['meal_date'])->where('meal', $data['meal'])->exists(), 409, 'تم تسجيل هذه الوجبة لهذا المريض اليوم مسبقًا.');
            $meal = HospitalMeal::create([...$data, 'admission_id' => $admission->id, 'meal_date' => $context['meal_date'], 'recorded_by' => $request->user()->id, 'recorded_at' => now()]);
            $names = ['breakfast' => 'الفطور', 'lunch' => 'الغداء', 'dinner' => 'العشاء'];
            $message = ($data['status'] === 'eaten' ? 'تناول المريض وجبة ' : 'لم يتناول المريض وجبة ').$names[$data['meal']];
            HospitalActivityRecorder::record($admission, $request->user()->id, 'meal_'.$data['status'], $message);
            return response()->json(['meal' => $meal], 201);
        });
    }

    private function patientId(Request $request): int
    {
        if ($request->user() instanceof FamilyMember) return $request->user()->patient_id;
        return $request->user()->patient()->firstOrFail()->id;
    }

    public function history(Request $request)
    {
        return response()->json(['activities' => HospitalActivity::whereHas('admission', fn ($q) => $q->where('patient_id', $this->patientId($request)))
            ->with('performedBy:id,first_name,last_name')->latest('id')->paginate(50)]);
    }

    public function familyNotifications(Request $request)
    {
        return response()->json(['notifications' => FamilyNotification::where('family_member_id', $request->user()->id)->with('activity')->latest('id')->paginate(50)]);
    }

    public function readNotification(Request $request, FamilyNotification $familyNotification)
    {
        abort_unless((int) $familyNotification->family_member_id === (int) $request->user()->id, 403);
        if (!$familyNotification->read_at) $familyNotification->update(['read_at' => now()]);
        return response()->json(['success' => true]);
    }
}
