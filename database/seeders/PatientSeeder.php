<?php

namespace Database\Seeders;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Seeder;

class PatientSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('email', 'patient@wisal.test')
            ->where('role', 'patient')
            ->firstOrFail();

        Patient::firstOrCreate(
            [
                'user_id' => $user->id,
            ],
            [
                'medical_record_number' => 'WISAL-0001',
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'date_of_birth' => '1998-05-15',
                'gender' => 'male',
                'blood_type' => 'O+',
                'address' => 'Amman, Jordan',
            ]
        );
    }
}