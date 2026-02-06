<?php

namespace App\Services;

use Carbon\Carbon;

class HumoParserService
{
    public function parse(string $message): ?array
    {
        $message = trim($message);

        if (str_contains($message, '💸 To\'lov')) {
            return $this->parseExpense($message);
        }

        if (str_contains($message, '🎉 To\'ldirish')) {
            return $this->parseIncome($message);
        }

        if (str_contains($message, '💸 Amaliyot')) {
            return $this->parseOperation($message);
        }

        if (str_contains($message, 'ℹ️ Karta hisobi o\'zgardi')) {
            return $this->parseBalanceChange($message);
        }

        if (str_contains($message, '🏧 Naqd pul yechish')) {
            return $this->parseWithdrawal($message);
        }

        return null;
    }

    private function parseExpense(string $message): array
    {
        $amount = $this->extractAmount($message, '➖');
        $terminal = $this->extractTerminal($message);
        $card = $this->extractCard($message);
        $date = $this->extractDate($message);
        $balance = $this->extractBalance($message);

        return [
            'type' => 'expense',
            'amount' => $amount,
            'terminal' => $terminal,
            'card_last_four' => $card,
            'transaction_date' => $date,
            'balance_after' => $balance,
        ];
    }

    private function parseIncome(string $message): array
    {
        $amount = $this->extractAmount($message, '➕');
        $terminal = $this->extractTerminal($message);
        $card = $this->extractCard($message);
        $date = $this->extractDate($message);
        $balance = $this->extractBalance($message);

        return [
            'type' => 'income',
            'amount' => $amount,
            'terminal' => $terminal,
            'card_last_four' => $card,
            'transaction_date' => $date,
            'balance_after' => $balance,
        ];
    }

    private function parseOperation(string $message): array
    {
        $amount = $this->extractAmount($message, '➖');
        $terminal = $this->extractTerminal($message);
        $card = $this->extractCard($message);
        $date = $this->extractDate($message);
        $balance = $this->extractBalance($message);

        return [
            'type' => 'expense',
            'amount' => $amount,
            'terminal' => $terminal,
            'card_last_four' => $card,
            'transaction_date' => $date,
            'balance_after' => $balance,
        ];
    }

    private function parseBalanceChange(string $message): array
    {
        preg_match('/💸\s+([\d,.]+)\s+UZS/', $message, $matches);
        $amount = isset($matches[1]) ? $this->parseNumber($matches[1]) : 0;

        $card = $this->extractCard($message);
        $date = $this->extractDate($message);

        return [
            'type' => 'income',
            'amount' => $amount,
            'terminal' => 'Karta hisobi o\'zgardi',
            'card_last_four' => $card,
            'transaction_date' => $date,
            'balance_after' => $amount,
        ];
    }

    private function parseWithdrawal(string $message): array
    {
        $amount = $this->extractAmount($message, '➖');
        $terminal = $this->extractTerminal($message);
        $card = $this->extractCard($message);
        $date = $this->extractDate($message);
        $balance = $this->extractBalance($message);

        return [
            'type' => 'withdrawal',
            'amount' => $amount,
            'terminal' => $terminal,
            'card_last_four' => $card,
            'transaction_date' => $date,
            'balance_after' => $balance,
        ];
    }

    private function extractAmount(string $message, string $sign): float
    {
        preg_match('/' . preg_quote($sign, '/') . '\s+([\d,.]+)\s+UZS/', $message, $matches);
        return isset($matches[1]) ? $this->parseNumber($matches[1]) : 0;
    }

    private function extractTerminal(string $message): ?string
    {
        if (preg_match('/📍\s+(.+)/', $message, $matches)) {
            return trim($matches[1]);
        }
        return null;
    }

    private function extractCard(string $message): string
    {
        if (preg_match('/💳\s+HUMOCARD\s+\*(\d+)/', $message, $matches)) {
            return $matches[1];
        }
        return '0000';
    }

    private function extractDate(string $message): Carbon
    {
        if (preg_match('/🕓\s+(\d{2}):(\d{2})\s+(\d{2})\.(\d{2})\.(\d{4})/', $message, $matches) ||
            preg_match('/🕘\s+(\d{2}):(\d{2})\s+(\d{2})\.(\d{2})\.(\d{4})/', $message, $matches)) {
            $hour = $matches[1];
            $minute = $matches[2];
            $day = $matches[3];
            $month = $matches[4];
            $year = $matches[5];

            return Carbon::createFromFormat('Y-m-d H:i:s', "$year-$month-$day $hour:$minute:00");
        }

        return Carbon::now();
    }

    private function extractBalance(string $message): ?float
    {
        if (preg_match('/💰\s+([\d,.]+)\s+UZS/', $message, $matches)) {
            return $this->parseNumber($matches[1]);
        }
        return null;
    }

    private function parseNumber(string $number): float
    {
        // Format is like: 57.989,00 where . is thousands separator and , is decimal
        // We need to convert to standard format: 57989.00

        // Remove all dots (thousands separators)
        $number = str_replace('.', '', $number);

        // Replace comma with dot (decimal separator)
        $number = str_replace(',', '.', $number);

        return (float)$number;
    }
}
