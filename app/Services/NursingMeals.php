<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class NursingMeals
{
    public static function context(): array
    {
        $now = now('Asia/Amman');
        if ($now->hour >= 7 && $now->hour < 15) {
            $shift = ['code' => 'A', 'label' => 'صباحي', 'hours' => '7 صباحًا – 3 عصرًا', 'allowed_meals' => ['breakfast', 'lunch']];
        } elseif ($now->hour >= 15 && $now->hour < 23) {
            $shift = ['code' => 'B', 'label' => 'مسائي', 'hours' => '3 عصرًا – 11 ليلًا', 'allowed_meals' => ['dinner']];
        } else {
            $shift = ['code' => 'C', 'label' => 'ليلي', 'hours' => '11 ليلًا – 7 صباحًا', 'allowed_meals' => []];
        }
        return [...$shift, 'meal_date' => $now->toDateString(), 'timezone' => 'Asia/Amman'];
    }

    public static function requireMeal(string $meal, array $context): void
    {
        if (in_array($meal, $context['allowed_meals'], true)) return;
        $messages = [
            'A' => 'الشفت الصباحي يسمح بتسجيل الفطور والغداء فقط.',
            'B' => 'الشفت المسائي يسمح بتسجيل العشاء فقط.',
            'C' => 'لا توجد وجبة رئيسية مجدولة في الشفت الليلي.',
        ];
        throw ValidationException::withMessages(['meal' => $messages[$context['code']]]);
    }
}
