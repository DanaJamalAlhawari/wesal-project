<?php

namespace App\Services;

use App\Models\VitalType;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class VitalMeasurements
{
    public static function rules(VitalType $type): ?array
    {
        return config('vitals.'.$type->code);
    }

    public static function validate(VitalType $type, array $data): array
    {
        $limits = self::rules($type);
        $two = $type->code === 'blood_pressure' || $type->supports_secondary_value;
        $rules = ['value'=>['required','numeric','decimal:0,3','between:'.($limits['min'] ?? 0).','.($limits['max'] ?? 9999999.999)],
            'secondary_value'=>$two ? ['required','numeric','decimal:0,3','between:'.($limits['secondary_min'] ?? 0).','.($limits['secondary_max'] ?? 9999999.999)] : ['prohibited']];
        if (($limits['step'] ?? null) === 1) {
            $rules['value'][]='integer';
            if ($two) $rules['secondary_value'][]='integer';
        }
        Validator::make($data,$rules,[
            'value.between'=>'القيمة خارج حدود الإدخال لهذا النوع: '.($limits['min'] ?? 0).' إلى '.($limits['max'] ?? 9999999.999).'.',
            'value.integer'=>'أدخلي عددًا صحيحًا لهذا القياس.',
            'secondary_value.required'=>'أدخلي الضغط الانبساطي أيضًا.',
            'secondary_value.prohibited'=>'هذا النوع يحتاج قراءة واحدة فقط.',
            'secondary_value.between'=>'القيمة الثانية خارج حدود الإدخال لهذا النوع.',
        ])->validate();
        if ($type->code === 'blood_pressure' && (float)$data['value'] <= (float)$data['secondary_value']) {
            throw ValidationException::withMessages(['secondary_value'=>'الضغط الانبساطي يجب أن يكون أقل من الانقباضي.']);
        }
        $unit = $data['unit'] ?? null;
        if ($unit === null || $unit === '') $unit = $type->default_unit ?: ($limits['unit'] ?? null);
        if (!$unit) throw ValidationException::withMessages(['unit'=>'حددي وحدة القياس.']);
        if ($limits && !in_array($unit,$limits['aliases'],true)) {
            throw ValidationException::withMessages(['unit'=>'الوحدة المعتمدة لهذا القياس هي '.$limits['unit'].'.']);
        }
        return [...$data,'unit'=>$limits['unit'] ?? $unit];
    }
}
