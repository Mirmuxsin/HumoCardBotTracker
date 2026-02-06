<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use App\Services\CategoryDetectionService;
use App\Services\HumoParserService;
use App\Services\TelegramClientService;
use Illuminate\Console\Command;

class FetchHumoMessages extends Command
{
    protected $signature = 'humo:fetch';
    protected $description = 'Fetch and process messages from HUMO Card bot';

    public function handle()
    {
        $this->info('Fetching messages from HUMO Card bot...');

        try {
            $telegramClient = new TelegramClientService();

            if (!$telegramClient->isAuthenticated()) {
                $this->error('Telegram client is not authenticated. Please run php artisan humo:auth first.');
                return 1;
            }

            $messages = $telegramClient->getMessages(50);
            $parser = new HumoParserService();
            $categoryDetector = new CategoryDetectionService();

            $newCount = 0;

            foreach ($messages as $message) {
                $existingTransaction = Transaction::where('telegram_message_id', $message['id'])->first();

                if ($existingTransaction) {
                    continue;
                }

                $parsed = $parser->parse($message['text']);

                if (!$parsed) {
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
            }

            $this->info("Processed {$newCount} new transactions.");
            return 0;
        } catch (\Exception $e) {
            $this->error('Error: ' . $e->getMessage());
            \Log::error('FetchHumoMessages error: ' . $e->getMessage());
            return 1;
        }
    }
}
