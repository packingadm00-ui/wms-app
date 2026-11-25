<?php

namespace Database\Seeders;

use App\Models\AllocationRuleDefault;
use Illuminate\Database\Seeder;


class AllocationRuleDefaultSeeder extends Seeder
{
    public function run(): void
    {
        $rules = [
            ['priority_order' => 1, 'po_category' => 'PROMO',    'target_percentage' => 100],
            ['priority_order' => 2, 'po_category' => 'PRE-PACK', 'target_percentage' => 100],
            ['priority_order' => 3, 'po_category' => 'UMA',      'target_percentage' => 50],
            ['priority_order' => 4, 'po_category' => 'DM-MP',    'target_percentage' => 100],
            ['priority_order' => 5, 'po_category' => 'UMA',      'target_percentage' => 75],
            ['priority_order' => 6, 'po_category' => 'BUFFER',   'target_percentage' => 75],
            ['priority_order' => 7, 'po_category' => 'UMA',      'target_percentage' => 100],
            ['priority_order' => 8, 'po_category' => 'BUFFER',   'target_percentage' => 100],
        ];

        foreach ($rules as $rule) {
            AllocationRuleDefault::updateOrCreate(
                ['priority_order' => $rule['priority_order']],
                array_merge($rule, ['is_active' => true])
            );
        }
    }
}
