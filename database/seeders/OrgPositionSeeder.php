<?php

namespace Database\Seeders;

use App\Models\OrgPosition;
use Illuminate\Database\Seeder;

class OrgPositionSeeder extends Seeder
{
    public function run(): void
    {
        // Clear existing positions to avoid duplicates
        OrgPosition::query()->delete();

        // Level 1 - President
        $president = OrgPosition::create([
            'name' => 'President',
            'level' => 1,
            'parent_id' => null,
        ]);

        // Level 2 - Vice President
        $vicePresident = OrgPosition::create([
            'name' => 'Vice President',
            'level' => 2,
            'parent_id' => $president->id,
        ]);

        // Level 3 - Secretary, Treasurer, Auditor
        $secretary = OrgPosition::create([
            'name' => 'Secretary',
            'level' => 3,
            'parent_id' => $vicePresident->id,
        ]);

        $treasurer = OrgPosition::create([
            'name' => 'Treasurer',
            'level' => 3,
            'parent_id' => $vicePresident->id,
        ]);

        $auditor = OrgPosition::create([
            'name' => 'Auditor',
            'level' => 3,
            'parent_id' => $vicePresident->id,
        ]);

        // Level 3 - Board of Directors (9 members)
        for ($i = 1; $i <= 9; $i++) {
            OrgPosition::create([
                'name' => "Director {$i}",
                'level' => 3,
                'parent_id' => $vicePresident->id,
            ]);
        }
    }
}
