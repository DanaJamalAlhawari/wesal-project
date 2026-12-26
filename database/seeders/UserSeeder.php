<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'first_name' => 'System',
                'last_name' => 'Admin',
                'email' => 'admin@wisal.test',
                'role' => 'admin',
            ],
            [
                'first_name' => 'Ahmad',
                'last_name' => 'Ali',
                'email' => 'doctor@wisal.test',
                'role' => 'doctor',
            ],
            [
                'first_name' => 'Sara',
                'last_name' => 'Omar',
                'email' => 'nurse@wisal.test',
                'role' => 'nurse',
            ],
            [
                'first_name' => 'Mohammad',
                'last_name' => 'Khaled',
                'email' => 'patient@wisal.test',
                'role' => 'patient',
            ],
            [
                'first_name' => 'Lina',
                'last_name' => 'Khaled',
                'email' => 'family@wisal.test',
                'role' => 'caregiver',
            ],
        ];

        foreach ($users as $data) {
            $user = User::firstOrNew([
                'email' => $data['email'],
            ]);

            if (!$user->exists) {
                $user->first_name = $data['first_name'];
                $user->last_name = $data['last_name'];
                $user->password = Hash::make('Wisal@123');
                $user->role = $data['role'];
                $user->status = 'active';
                $user->preferred_language = 'en';
                $user->email_verified_at = now();

                $user->save();
            }
        }
    }
}
