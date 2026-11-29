<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            [
                'name' => 'Emergency Department',
                'description' => 'Emergency care services.',
                'location' => 'Ground Floor',
            ],
            [
                'name' => 'Cardiology',
                'description' => 'Cardiovascular care services.',
                'location' => 'First Floor',
            ],
            [
                'name' => 'Internal Medicine',
                'description' => 'Internal medicine services.',
                'location' => 'Second Floor',
            ],
            [
                'name' => 'General Surgery',
                'description' => 'General surgical services.',
                'location' => 'Third Floor',
            ],
            [
                'name' => 'Pediatrics',
                'description' => 'Healthcare services for children.',
                'location' => 'Fourth Floor',
            ],
            [
                'name' => 'Intensive Care Unit',
                'description' => 'Intensive care services.',
                'location' => 'Fifth Floor',
            ],
        ];

        foreach ($departments as $department) {
            Department::firstOrCreate(
                ['name' => $department['name']],
                [
                    'description' => $department['description'],
                    'location' => $department['location'],
                    'is_active' => true,
                ]
            );
        }
    }
}