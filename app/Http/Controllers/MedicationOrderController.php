<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\HospitalMedicationDose;
use App\Models\HospitalMedicationOrder;
use App\Services\MedicationSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Services\MedicationForms;

class MedicationOrderController extends Controller
{
    private function data(Request $request): array
    {
        $type = $request->input('form_type');
        $form = is_string($type) ? (MedicationForms::all()[$type] ?? null) : null;
        $data = $request->validate([
            'form_type' => ['nullable', Rule::in(array_keys(MedicationForms::all()))],
            'admission_id' => 'required|integer|exists:admissions,id',
            'medication_name' => 'required|string|max:200', 'strength' => 'nullable|numeric|decimal:0,3|gt:0|max:9999999.999',
            'strength_unit' => 'nullable|required_with:strength|string|max:20',
            'quantity_per_dose' => 'exclude_if:form_type,topical,other|required|numeric|decimal:0,3|gt:0|max:9999999.999',
            'dose_unit' => array_filter(['exclude_if:form_type,topical,other', 'required', 'string', 'max:30', $form && $form['units'] ? Rule::in($form['units']) : null]),
            'administration_route' => array_filter(['nullable', 'string', 'max:50', $form && $form['routes'] ? Rule::in($form['routes']) : null]),
            'dose_description' => 'exclude_unless:form_type,topical,other|required|string|max:500',
            'application_site' => 'exclude_unless:form_type,topical,drops|required|string|max:200',
            'infusion_volume_ml' => 'exclude_unless:form_type,iv|required|numeric|decimal:0,3|gt:0|max:9999999.999',
            'infusion_duration_minutes' => 'exclude_unless:form_type,iv|required|integer|min:1|max:999999',
            'times_per_day' => 'required|integer|min:1|max:24', 'daily_times' => 'required|array|min:1|max:24',
            'daily_times.*' => 'required|date_format:H:i|distinct',
            'starts_on' => 'required|date_format:Y-m-d', 'ends_on' => 'required|date_format:Y-m-d|after_or_equal:starts_on',
            'timezone' => 'required|timezone', 'instructions' => 'nullable|string|max:5000',
        ], [
            'starts_on.required' => 'اختاري تاريخ بداية الدواء.',
            'starts_on.date_format' => 'تاريخ البداية غير صالح.',
            'ends_on.required' => 'اختاري تاريخ نهاية الدواء.',
            'ends_on.date_format' => 'تاريخ النهاية غير صالح.',
            'ends_on.after_or_equal' => 'تاريخ النهاية يجب ألا يسبق تاريخ البداية.',
        ]);
        foreach (['strength', 'quantity_per_dose'] as $field) {
            if (!isset($data[$field])) continue;
            $data[$field] = rtrim(rtrim(number_format((float) $data[$field], 3, '.', ''), '0'), '.');
        }
        return $data;
    }

    private function authorizeAdmission(Request $request, Admission $admission): void
    {
        abort_unless((int) $admission->doctor_id === (int) $request->user()->id, 403);
        abort_unless($admission->status === 'admitted', 409, 'The admission is no longer active.');
    }

    public function preview(Request $request)
    {
        $data = $this->data($request);
        $this->authorizeAdmission($request, Admission::findOrFail($data['admission_id']));
        $schedule = MedicationSchedule::build($data);
        return response()->json(['schedule' => $schedule, 'count' => count($schedule), 'timezone' => $data['timezone'], 'dose_summary' => $this->description($data)]);
    }

    public function store(Request $request)
    {
        return $this->saveOrder($request);
    }

    public function index(Request $request, Admission $admission)
    {
        $this->authorizeAdmission($request, $admission);
        return response()->json(['orders' => HospitalMedicationOrder::where('admission_id', $admission->id)
            ->latest('id')->paginate(20)]);
    }

    public function show(Request $request, HospitalMedicationOrder $order)
    {
        $this->authorizeAdmission($request, Admission::findOrFail($order->admission_id));
        return response()->json(['order' => $order]);
    }

    public function update(Request $request, HospitalMedicationOrder $order)
    {
        $this->authorizeAdmission($request, Admission::findOrFail($order->admission_id));
        abort_unless((int) $request->input('admission_id') === (int) $order->admission_id, 422, 'لا يمكن نقل وصفة إلى مريض آخر.');
        return $this->saveOrder($request, $order);
    }

    private function saveOrder(Request $request, ?HospitalMedicationOrder $existing = null)
    {
        $request->validate(['confirmed' => 'required|accepted']);
        $data = $this->data($request);
        return DB::transaction(function () use ($request, $data, $existing) {
            $admission = Admission::lockForUpdate()->findOrFail($data['admission_id']);
            $this->authorizeAdmission($request, $admission);
            $schedule = MedicationSchedule::build($data);
            if ($existing) {
                $existing = HospitalMedicationOrder::lockForUpdate()->findOrFail($existing->id);
                // Never overwrite a nurse's recorded administration or remove its history.
                $existing->doses()->where('status', 'pending')->update(['status' => 'cancelled']);
            }
            $dosage = isset($data['dose_description']) ? mb_substr($data['dose_description'], 0, 100)
                : $data['quantity_per_dose'].' '.$data['dose_unit'].(isset($data['strength']) ? ' × '.$data['strength'].' '.$data['strength_unit'] : '');
            $dates = array_map(fn ($row) => \Carbon\Carbon::parse($row['scheduled_at'])->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s'), $schedule);
            abort_if(HospitalMedicationDose::where('admission_id', $admission->id)->where('medication_name', $data['medication_name'])
                ->where('dosage', $dosage)->where('instructions', $this->description($data)."\n".($data['instructions'] ?? ''))
                ->whereIn('scheduled_at', $dates)->where('status', '!=', 'cancelled')->exists(), 409, 'An identical dose is already scheduled.');
            $values = [...array_fill_keys(['strength', 'strength_unit', 'quantity_per_dose', 'dose_unit',
                'administration_route', 'form_type', 'dose_description', 'application_site',
                'infusion_volume_ml', 'infusion_duration_minutes', 'instructions'], null),
                ...$data, 'doctor_id' => $request->user()->id];
            if ($existing) { $existing->update($values); $order = $existing->fresh(); }
            else $order = HospitalMedicationOrder::create($values);
            foreach ($dates as $date) {
                HospitalMedicationDose::create(['hospital_medication_order_id' => $order->id,
                    'admission_id' => $admission->id, 'ordered_by' => $request->user()->id,
                    'medication_name' => $data['medication_name'], 'dosage' => $dosage,
                    'instructions' => $this->description($data)."\n".($data['instructions'] ?? ''),
                    'scheduled_at' => $date, 'status' => 'pending']);
            }
            return response()->json(['order' => $order, 'dose_count' => count($dates)], $existing ? 200 : 201);
        });
    }

    public function forms() { return response()->json(['forms' => MedicationForms::all()]); }

    private function description(array $data): string
    {
        $text = isset($data['dose_description']) ? $data['dose_description'] : $data['quantity_per_dose'].' '.$data['dose_unit'];
        if (isset($data['strength'])) $text .= ' — التركيز: '.$data['strength'].' '.$data['strength_unit'];
        if (!empty($data['administration_route'])) $text .= ' — طريقة الإعطاء: '.$data['administration_route'];
        if (isset($data['form_type'])) $text = 'النوع: '.MedicationForms::all()[$data['form_type']]['label'].' — '.$text;
        if (isset($data['application_site'])) $text .= ' — الموضع: '.$data['application_site'];
        if (isset($data['infusion_volume_ml'])) $text .= ' — حجم التسريب: '.$data['infusion_volume_ml'].' ml — المدة: '.$data['infusion_duration_minutes'].' دقيقة';
        return $text;
    }
}
