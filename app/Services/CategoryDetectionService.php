<?php

namespace App\Services;

use App\Models\Category;
use App\Models\OpenaiLog;
use App\Models\TerminalCategory;
use OpenAI\Laravel\Facades\OpenAI;

class CategoryDetectionService
{
    public function detectCategory(string $terminal, string $type): ?int
    {
        $existingMapping = TerminalCategory::where('terminal_name', $terminal)->first();
        if ($existingMapping) {
            return $existingMapping->category_id;
        }

        $openAiKey = config('openai.api_key');
        if (!$openAiKey) {
            return null;
        }

        try {
            $categories = Category::where('type', $type)->pluck('name')->toArray();

            if (empty($categories)) {
                return null;
            }

            $prompt = $this->buildPrompt($terminal, $type, $categories);

            $response = OpenAI::chat()->create([
                'model' => 'gpt-4o-mini',
                'messages' => [
                    ['role' => 'system', 'content' => 'You are a financial transaction categorization assistant. Respond only with the exact category name from the provided list.'],
                    ['role' => 'user', 'content' => $prompt],
                ],
                'temperature' => 0.3,
                'max_tokens' => 50,
            ]);

            $categoryName = trim($response->choices[0]->message->content);
            $tokensUsed = $response->usage->totalTokens;
            $cost = $this->calculateCost($tokensUsed);

            OpenaiLog::create([
                'tokens_used' => $tokensUsed,
                'cost' => $cost,
                'model' => 'gpt-4o-mini',
                'prompt' => $prompt,
                'response' => $categoryName,
            ]);

            $category = Category::where('name', $categoryName)
                ->where('type', $type)
                ->first();

            if ($category) {
                TerminalCategory::create([
                    'terminal_name' => $terminal,
                    'category_id' => $category->id,
                ]);

                return $category->id;
            }

            return null;
        } catch (\Exception $e) {
            \Log::error('OpenAI category detection failed: ' . $e->getMessage());
            return null;
        }
    }

    private function buildPrompt(string $terminal, string $type, array $categories): string
    {
        $categoriesList = implode(', ', $categories);
        $transactionType = $type === 'expense' ? 'expense' : 'income';

        return "Given the terminal/merchant name: \"{$terminal}\" for a {$transactionType} transaction, " .
               "which category from this list best fits it?\n\n" .
               "Categories: {$categoriesList}\n\n" .
               "Respond with ONLY the category name, nothing else.";
    }

    private function calculateCost(int $tokens): float
    {
        $costPerMillionTokens = 0.15;
        return ($tokens / 1000000) * $costPerMillionTokens;
    }
}
