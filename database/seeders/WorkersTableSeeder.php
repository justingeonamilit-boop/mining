<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WorkersTableSeeder extends Seeder
{
    public function run(): void
    {
        $workers = [
            [
                'employee_id' => 'EMP001',
                'name' => 'Justin Geo R. Namilit',
                'department' => 'Mining Operations',
                'location' => 'Pit A',
                'status' => 'active',
                'base_salary' => 25000.00,
                'deductions' => 2000.00,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'employee_id' => 'EMP002',
                'name' => 'Jhedelson Mosa',
                'department' => 'Ore Processing',
                'location' => 'Processing Plant',
                'status' => 'active',
                'base_salary' => 23000.00,
                'deductions' => 1800.00,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'employee_id' => 'EMP003',
                'name' => 'Sanger Santillana',
                'department' => 'Equipment Maintenance',
                'location' => 'Processing Plant',
                'status' => 'active',
                'base_salary' => 24000.00,
                'deductions' => 1900.00,
                'created_at' => now(),
                'updated_at' => now(),
            ],

        ];

        DB::table('workers')->insert($workers);
    }
}
