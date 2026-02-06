<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use App\Services\CategoryDetectionService;
use App\Services\HumoParserService;
use App\Services\TelegramClientService;
use Illuminate\Console\Command;

class FetchHistoricalMessages extends Command
{
    protected $signature = 'humo:fetch-history {--limit=500 : Number of messages to fetch}';
    protected $description = 'Fetch historical messages (last 2-3 months) from HUMO Card bot';

    public function handle()
    {
        $limit = (int) $this->option('limit');

        $this->info("Fetching last {$limit} messages from HUMO Card bot...");
        $this->warn('This may take a while depending on the number of messages.');

        try {
            $telegramClient = new TelegramClientService();

            if (!$telegramClient->isAuthenticated()) {
                $this->error('Telegram client is not authenticated. Please run php artisan humo:auth first.');
                return 1;
            }

            $messages = $telegramClient->getMessages($limit);
            $this->info('Found ' . count($messages) . ' messages.');

            $parser = new HumoParserService();
            $categoryDetector = new CategoryDetectionService();

            $newCount = 0;
            $skippedCount = 0;
            $errorCount = 0;

            $progressBar = $this->output->createProgressBar(count($messages));
            $progressBar->start();

            foreach ($messages as $message) {
                $existingTransaction = Transaction::where('telegram_message_id', $message['id'])->first();

                if ($existingTransaction) {
                    $skippedCount++;
                    $progressBar->advance();
                    continue;
                }

                $parsed = $parser->parse($message['text']);

                if (!$parsed) {
                    $errorCount++;
                    $progressBar->advance();
                    continue;
                }

                $categoryId = null;
                $categorizedByAi = false;

                if ($parsed['terminal']) {
                    $transactionType = $parsed['type'] === 'expense' || $parsed['type'] === 'withdrawal' ? 'expense' : 'income';
                    $categoryId = $categoryDetector->detectCategory($parsed['terminal'], $transactionType);
                    $categorizedByAi = $categoryId !== null;
                }

                Transaction::create([
                    'type' => $parsed['type'],
                    'amount' => $parsed['amount'],
                    'terminal' => $parsed['terminal'],
                    'card_last_four' => $parsed['card_last_four'],
                    'transaction_date' => $parsed['transaction_date'],
                    'balance_after' => $parsed['balance_after'],
                    'category_id' => $categoryId,
                    'raw_message' => $message['text'],
                    'telegram_message_id' => $message['id'],
                    'categorized_by_ai' => $categorizedByAi,
                ]);

                $newCount++;
                $progressBar->advance();
            }

            $progressBar->finish();
            $this->newLine(2);

            $this->info("✓ Processed {$newCount} new transactions");
            $this->info("- Skipped {$skippedCount} existing transactions");

            if ($errorCount > 0) {
                $this->warn("⚠ Failed to parse {$errorCount} messages");
            }

            return 0;
        } catch (\Exception $e) {
            $this->error('Error: ' . $e->getMessage());
            \Log::error('FetchHistoricalMessages error: ' . $e->getMessage());
            return 1;
        }
    }
}
