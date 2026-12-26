<?php

namespace App\Services;

use App\Models\VitalSign;
use Carbon\Carbon;

class NursingRounds
{
    public static function context(?string $time = null): array
    {
        $date = $time ? Carbon::parse($time)->timezone('Asia/Amman') : now('Asia/Amman');
        $code = $date->hour >= 7 && $date->hour < 15 ? 'A' : ($date->hour >= 15 && $date->hour < 23 ? 'B' : 'C');
        if ($date->hour < 7) $date->subDay(); // The overnight C shift belongs to its starting day.
        return ['code'=>$code, 'date'=>$date->toDateString()];
    }

    private static function readings(int $admissionId, array $context)
    {
        return VitalSign::where('admission_id',$admissionId)->where('nursing_shift_code',$context['code'])
            ->whereDate('nursing_shift_date',$context['date']);
    }

    public static function summary(int $admissionId): array
    {
        $context = self::context();
        $types = [];
        foreach (self::readings($admissionId,$context)->get(['vital_type_id','nursing_round']) as $reading) {
            $id = $reading->vital_type_id;
            $types[$id] ??= ['type_id'=>$id, 'first'=>false, 'second'=>false, 'extra'=>0];
            if ($reading->nursing_round === 'extra') $types[$id]['extra']++;
            elseif (in_array($reading->nursing_round,['first','second'],true)) $types[$id][$reading->nursing_round] = true;
        }
        return [...$context,'types'=>array_values($types)];
    }

    // Called while the admission is locked, so two nurses cannot consume the same main slot.
    public static function assign(int $admissionId, int $typeId, string $time, ?string $requested): array
    {
        $context = self::context($time);
        $used = self::readings($admissionId,$context)->where('vital_type_id',$typeId)->pluck('nursing_round')->all();
        $round = $requested ?? (!in_array('first',$used,true) ? 'first' : (!in_array('second',$used,true) ? 'second' : 'extra'));
        if ($round !== 'extra' && in_array($round,$used,true)) $round = 'extra';
        return ['nursing_round'=>$round,'nursing_shift_code'=>$context['code'],'nursing_shift_date'=>$context['date']];
    }
}
