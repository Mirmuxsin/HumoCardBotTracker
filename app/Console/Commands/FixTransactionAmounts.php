<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use App\Services\HumoParserService;
use Illuminate\Console\Command;

class FixTransactionAmounts extends Command
{
    protected $signature = 'humo:fix-amounts';
    protected $description = 'Re-parse all transactions to fix incorrect amounts';

    public function handle()
    {
        $this->info('Re-parsing all transactions to fix amounts...');

        $transactions = Transaction::all();
        $parser = new HumoParserService();

        $fixed = 0;
        $errors = 0;

        $progressBar = $this->output->createProgressBar($transactions->count());
        $progressBar->start();

        foreach ($transactions as $transaction) {
            try {
                $parsed = $parser->parse($transaction->raw_message);

                if ($parsed) {
                    // Check if amount changed
                    if ($parsed['amount'] != $transaction->amount) {
                        $this->newLine();
                        $this->info("Fixing transaction #{$transaction->id}:");
                        $this->line("  Old amount: {$transaction->amount}");
                        $this->line("  New amount: {$parsed['amount']}");

                        $transaction->update([
                            'amount' => $parsed['amount'],
                            'balance_after' => $parsed['balance_after'] ?? $transaction->balance_after,
                        ]);

                        $fixed++;
                    }
                }

                $progressBar->advance();
            } catch (\Exception $e) {
                $errors++;
                $this->newLine();
                $this->error("Failed to parse transaction #{$transaction->id}: " . $e->getMessage());
                $progressBar->advance();
            }
        }

        $progressBar->finish();
        $this->newLine(2);

        $this->info("✓ Fixed {$fixed} transactions");
        $this->info("✓ Skipped " . ($transactions->count() - $fixed - $errors) . " transactions (already correct)");

        if ($errors > 0) {
            $this->warn("⚠ {$errors} transactions had errors");
        }

        return 0;
    }
}
