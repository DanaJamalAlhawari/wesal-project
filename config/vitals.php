<?php

return [
    // Prototype data-entry limits, NOT normal ranges or diagnostic/alert thresholds.
    // A hospital must approve its own limits before clinical deployment.
    'blood_pressure' => ['unit'=>'mmHg', 'aliases'=>['mmHg','mm[Hg]'], 'min'=>1, 'max'=>400, 'secondary_min'=>1, 'secondary_max'=>300, 'step'=>1, 'label'=>'الضغط الانقباضي', 'secondary_label'=>'الضغط الانبساطي'],
    'blood_glucose' => ['unit'=>'mg/dL', 'aliases'=>['mg/dL'], 'min'=>0, 'max'=>2000, 'step'=>0.1, 'label'=>'سكر الدم'],
    'temperature' => ['unit'=>'°C', 'aliases'=>['°C','C','Cel'], 'min'=>20, 'max'=>50, 'step'=>0.1, 'label'=>'درجة الحرارة'],
    'oxygen_saturation' => ['unit'=>'%', 'aliases'=>['%'], 'min'=>0, 'max'=>100, 'step'=>0.1, 'label'=>'تشبع الأكسجين'],
    'heart_rate' => ['unit'=>'bpm', 'aliases'=>['bpm','/min'], 'min'=>0, 'max'=>400, 'step'=>1, 'label'=>'نبض القلب'],
    'respiratory_rate' => ['unit'=>'breaths/min', 'aliases'=>['breaths/min','/min'], 'min'=>0, 'max'=>150, 'step'=>1, 'label'=>'معدل التنفس'],
];
