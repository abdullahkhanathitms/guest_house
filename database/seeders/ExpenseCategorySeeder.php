<?php

namespace Database\Seeders;

use App\Models\ExpenseCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ExpenseCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Salary Expenses',
            'Cleaning Expenses',
            'Food Expenses',
            'Electricity Bills',
            'Gas Bills',
            'Water Bills',
            'Maintenance and Repair',
            'Office Expenses',
            'Staff Expenses',
            'Other Expenses',
        ];

        foreach ($categories as $name) {
            ExpenseCategory::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'is_system' => true,
                    'is_active' => true,
                ]
            );
        }
    }
}
