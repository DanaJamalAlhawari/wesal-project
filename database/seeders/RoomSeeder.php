<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Room;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    public function run(): void
    {
        $departments = Department::all();

        foreach ($departments as $department) {
            for ($i = 1; $i <= 3; $i++) {
                Room::firstOrCreate(
                    [
                        'department_id' => $department->id,
                        'room_number' => $department->id . '0' . $i,
                    ],
                    [
                        'room_type' => 'Standard',
                        'capacity' => 2,
                        'status' => 'available',
                    ]
                );
            }
        }
    }
}