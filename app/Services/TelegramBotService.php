<?php

namespace App\Services;

use App\Models\Category;
use App\Models\OpenaiLog;
use App\Models\TerminalCategory;
use App\Models\Transaction;
use Telegram\Bot\Api;
use Telegram\Bot\Keyboard\Keyboard;

class TelegramBotService
{
    private Api $telegram;

    public function __construct()
    {
        $token = env('TELEGRAM_BOT_TOKEN');
        if (!$token) {
            throw new \Exception('TELEGRAM_BOT_TOKEN not set in .env file');
        }

        $this->telegram = new Api($token);
    }

    public function handleUpdate($update): void
    {
        if (!isset($update['message'])) {
            return;
        }

        $message = $update['message'];
        $chatId = $message['chat']['id'];
        $text = $message['text'] ?? '';

        if (str_starts_with($text, '/')) {
            $this->handleCommand($chatId, $text);
        }
    }

    private function handleCommand(int $chatId, string $command): void
    {
        $parts = explode(' ', $command);
        $cmd = $parts[0];

        switch ($cmd) {
            case '/start':
                $this->sendWelcomeMessage($chatId);
                break;
            case '/stats':
                $this->sendStats($chatId);
                break;
            case '/categories':
                $this->sendCategories($chatId);
                break;
            case '/terminals':
                $this->sendTerminals($chatId);
                break;
            case '/openai':
                $this->sendOpenAiStats($chatId);
                break;
            case '/recent':
                $this->sendRecentTransactions($chatId);
                break;
            default:
                $this->sendMessage($chatId, 'Unknown command. Use /start to see available commands.');
        }
    }

    private function sendWelcomeMessage(int $chatId): void
    {
        $text = "🏦 *HUMO Finance Tracker*\n\n" .
                "Available commands:\n" .
                "/stats - View financial statistics\n" .
                "/categories - Manage categories\n" .
                "/terminals - View terminal mappings\n" .
                "/openai - OpenAI usage statistics\n" .
                "/recent - View recent transactions";

        $this->sendMessage($chatId, $text);
    }

    private function sendStats(int $chatId): void
    {
        $totalExpenses = Transaction::whereIn('type', ['expense', 'withdrawal'])->sum('amount');
        $totalIncome = Transaction::where('type', 'income')->sum('amount');
        $balance = $totalIncome - $totalExpenses;

        $thisMonthExpenses = Transaction::whereIn('type', ['expense', 'withdrawal'])
            ->whereMonth('transaction_date', now()->month)
            ->sum('amount');

        $thisMonthIncome = Transaction::where('type', 'income')
            ->whereMonth('transaction_date', now()->month)
            ->sum('amount');

        $expensesByCategory = Transaction::whereIn('type', ['expense', 'withdrawal'])
            ->whereMonth('transaction_date', now()->month)
            ->whereNotNull('category_id')
            ->selectRaw('category_id, SUM(amount) as total')
            ->groupBy('category_id')
            ->with('category')
            ->get();

        $text = "📊 *Financial Statistics*\n\n";
        $text .= "💰 *Total Balance:* " . number_format($balance, 2) . " UZS\n";
        $text .= "📈 *Total Income:* " . number_format($totalIncome, 2) . " UZS\n";
        $text .= "📉 *Total Expenses:* " . number_format($totalExpenses, 2) . " UZS\n\n";

        $text .= "📅 *This Month:*\n";
        $text .= "Income: " . number_format($thisMonthIncome, 2) . " UZS\n";
        $text .= "Expenses: " . number_format($thisMonthExpenses, 2) . " UZS\n\n";

        if ($expensesByCategory->isNotEmpty()) {
            $text .= "🏷️ *Expenses by Category (This Month):*\n";
            foreach ($expensesByCategory as $item) {
                $categoryName = $item->category->name ?? 'Uncategorized';
                $text .= "• {$categoryName}: " . number_format($item->total, 2) . " UZS\n";
            }
        }

        $this->sendMessage($chatId, $text);
    }

    private function sendCategories(int $chatId): void
    {
        $categories = Category::all();

        if ($categories->isEmpty()) {
            $this->sendMessage($chatId, 'No categories found. Create some first!');
            return;
        }

        $text = "🏷️ *Categories:*\n\n";

        $expenseCategories = $categories->where('type', 'expense');
        $incomeCategories = $categories->where('type', 'income');

        if ($expenseCategories->isNotEmpty()) {
            $text .= "📉 *Expense Categories:*\n";
            foreach ($expenseCategories as $category) {
                $text .= "• {$category->name}\n";
            }
            $text .= "\n";
        }

        if ($incomeCategories->isNotEmpty()) {
            $text .= "📈 *Income Categories:*\n";
            foreach ($incomeCategories as $category) {
                $text .= "• {$category->name}\n";
            }
        }

        $this->sendMessage($chatId, $text);
    }

    private function sendTerminals(int $chatId): void
    {
        $terminals = TerminalCategory::with('category')->get();

        if ($terminals->isEmpty()) {
            $this->sendMessage($chatId, 'No terminal mappings found yet.');
            return;
        }

        $text = "🏪 *Terminal → Category Mappings:*\n\n";

        foreach ($terminals as $terminal) {
            $categoryName = $terminal->category->name ?? 'Unknown';
            $text .= "• {$terminal->terminal_name}\n  → {$categoryName}\n\n";
        }

        $this->sendMessage($chatId, $text);
    }

    private function sendOpenAiStats(int $chatId): void
    {
        $totalTokens = OpenaiLog::sum('tokens_used');
        $totalCost = OpenaiLog::sum('cost');
        $requestCount = OpenaiLog::count();

        $text = "🤖 *OpenAI Usage Statistics:*\n\n";
        $text .= "📊 Total Requests: {$requestCount}\n";
        $text .= "🎫 Total Tokens Used: " . number_format($totalTokens) . "\n";
        $text .= "💵 Total Cost: $" . number_format($totalCost, 6) . " USD\n";

        if ($requestCount > 0) {
            $avgTokens = $totalTokens / $requestCount;
            $avgCost = $totalCost / $requestCount;
            $text .= "\n📈 Average per request:\n";
            $text .= "Tokens: " . number_format($avgTokens, 0) . "\n";
            $text .= "Cost: $" . number_format($avgCost, 6) . " USD\n";
        }

        $this->sendMessage($chatId, $text);
    }

    private function sendRecentTransactions(int $chatId): void
    {
        $transactions = Transaction::with('category')
            ->orderBy('transaction_date', 'desc')
            ->limit(10)
            ->get();

        if ($transactions->isEmpty()) {
            $this->sendMessage($chatId, 'No transactions found.');
            return;
        }

        $text = "📝 *Recent Transactions:*\n\n";

        foreach ($transactions as $transaction) {
            $icon = match ($transaction->type) {
                'expense' => '💸',
                'income' => '🎉',
                'withdrawal' => '🏧',
                default => 'ℹ️',
            };

            $categoryName = $transaction->category->name ?? 'Uncategorized';
            $amount = number_format($transaction->amount, 2);
            $date = $transaction->transaction_date->format('d.m.Y H:i');

            $text .= "{$icon} {$amount} UZS\n";
            $text .= "📍 {$transaction->terminal}\n";
            $text .= "🏷️ {$categoryName}\n";
            $text .= "📅 {$date}\n\n";
        }

        $this->sendMessage($chatId, $text);
    }

    private function sendMessage(int $chatId, string $text): void
    {
        $this->telegram->sendMessage([
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'Markdown',
        ]);
    }

    public function setWebhook(string $url): bool
    {
        try {
            $this->telegram->setWebhook(['url' => $url]);
            return true;
        } catch (\Exception $e) {
            \Log::error('Failed to set webhook: ' . $e->getMessage());
            return false;
        }
    }
}
