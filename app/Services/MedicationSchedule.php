<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class MedicationSchedule
{
    // Generate explicit doctor-selected wall-clock times, never infer an interval from frequency.
    public static function build(array $data): array
    {
        if (count($data['daily_times']) !== (int) $data['times_per_day']) self::fail('The number of selected times must match times per day.');
        $start = Carbon::parse($data['starts_on'], $data['timezone'])->startOfDay();
        $end = Carbon::parse($data['ends_on'], $data['timezone'])->startOfDay();
        if ($start->lt(Carbon::now($data['timezone'])->startOfDay())) {
            throw ValidationException::withMessages(['starts_on' => 'تاريخ البداية يجب أن يكون اليوم أو بعده.']);
        }
        if ($end->lt($start)) {
            throw ValidationException::withMessages(['ends_on' => 'تاريخ النهاية يجب ألا يسبق تاريخ البداية.']);
        }
        $days = (int) $start->diffInDays($end) + 1;
        if ($days > 90) throw ValidationException::withMessages(['ends_on' => 'مدة الوصفة لا تتجاوز 90 يومًا.']);
        if ($days * count($data['daily_times']) > 1000) self::fail('الحد الأقصى 1000 جرعة للوصفة.');
        $times = $data['daily_times']; sort($times);
        $schedule = [];
        for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
            foreach ($times as $time) {
                $local = $day->format('Y-m-d').' '.$time;
                $date = Carbon::createFromFormat('!Y-m-d H:i', $local, $data['timezone']);
                if ($date->format('Y-m-d H:i') !== $local) self::fail('A selected time does not exist on this date in this timezone.');
                $schedule[] = ['local_time' => $local, 'scheduled_at' => $date->utc()->toIso8601String()];
            }
        }
        return $schedule;
    }

    private static function fail(string $message): never { throw ValidationException::withMessages(['daily_times' => $message]); }
}
