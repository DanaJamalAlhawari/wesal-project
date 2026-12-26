<?php

namespace App\Services;

class MedicationForms
{
    public static function all(): array
    {
        return [
            'tablet' => ['label' => 'حبوب', 'units' => ['حبة'], 'routes' => ['عن طريق الفم']],
            'capsule' => ['label' => 'كبسولات', 'units' => ['كبسولة'], 'routes' => ['عن طريق الفم']],
            'liquid' => ['label' => 'شراب / محلول فموي', 'units' => ['ml', 'mg'], 'routes' => ['عن طريق الفم']],
            'injection' => ['label' => 'حقن', 'units' => ['ml', 'mg', 'وحدة'], 'routes' => ['عضلي', 'تحت الجلد', 'وريدي']],
            'iv' => ['label' => 'تسريب وريدي', 'units' => ['ml', 'mg', 'وحدة'], 'routes' => ['تسريب وريدي']],
            'topical' => ['label' => 'كريم / مرهم / دهون موضعية', 'units' => [], 'routes' => ['موضعي']],
            'suppository' => ['label' => 'تحاميل', 'units' => ['تحميلة'], 'routes' => ['شرجي', 'مهبلي']],
            'drops' => ['label' => 'قطرات', 'units' => ['قطرة'], 'routes' => ['العين', 'الأذن', 'الأنف', 'عن طريق الفم']],
            'inhaler' => ['label' => 'بخاخ / استنشاق', 'units' => ['بخة', 'ml'], 'routes' => ['استنشاق']],
            'other' => ['label' => 'نوع آخر', 'units' => [], 'routes' => []],
        ];
    }
}
