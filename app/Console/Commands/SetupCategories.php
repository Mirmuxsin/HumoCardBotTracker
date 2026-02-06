<?php

namespace App\Console\Commands;

use App\Models\Category;
use Illuminate\Console\Command;

class SetupCategories extends Command
{
    protected $signature = 'humo:setup-categories';
    protected $description = 'Setup initial expense and income categories';

    public function handle()
    {
        $this->info('Setting up initial categories...');

        $expenseCategories = [
            'Food & Dining',
            'Transportation',
            'Shopping',
            'Entertainment',
            'Bills & Utilities',
            'Healthcare',
            'Education',
            'Travel',
            'Groceries',
            'Other Expenses',
        ];

        $incomeCategories = [
            'Salary',
            'Bonus',
            'Refund',
            'Transfer',
            'Other Income',
        ];

        foreach ($expenseCategories as $name) {
            Category::firstOrCreate(
                ['name' => $name],
                ['type' => 'expense']
            );
        }

        foreach ($incomeCategories as $name) {
            Category::firstOrCreate(
                ['name' => $name],
                ['type' => 'income']
            );
        }

        $this->info('Categories setup complete!');
        $this->info('Created ' . count($expenseCategories) . ' expense categories');
        $this->info('Created ' . count($incomeCategories) . ' income categories');

        return 0;
    }
}
