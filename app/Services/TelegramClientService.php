<?php

namespace App\Services;

use danog\MadelineProto\API;
use danog\MadelineProto\Settings;

class TelegramClientService
{
    private API $madelineProto;
    private const HUMO_BOT_CHAT_ID = 856254490;

    public function __construct()
    {
        $sessionPath = storage_path('app/telegram_session/session.madeline');

        $settings = new Settings();
        $settings->getAppInfo()
            ->setApiId((int)env('TELEGRAM_API_ID'))
            ->setApiHash(env('TELEGRAM_API_HASH'));

        if (!file_exists(dirname($sessionPath))) {
            mkdir(dirname($sessionPath), 0755, true);
        }

        $this->madelineProto = new API($sessionPath, $settings);
    }

    public function start(): void
    {
        $this->madelineProto->start();
    }

    public function getMessages(int $limit = 100): array
    {
        try {
            $result = [];
            $batchSize = 100; // MTProto limit per request
            $offsetId = 0;
            $totalFetched = 0;

            while ($totalFetched < $limit) {
                $currentLimit = min($batchSize, $limit - $totalFetched);

                $messages = $this->madelineProto->messages->getHistory([
                    'peer' => self::HUMO_BOT_CHAT_ID,
                    'limit' => $currentLimit,
                    'offset_id' => $offsetId,
                    'offset_date' => 0,
                    'add_offset' => 0,
                    'max_id' => 0,
                    'min_id' => 0,
                    'hash' => 0,
                ]);

                if (!isset($messages['messages']) || empty($messages['messages'])) {
                    // No more messages
                    break;
                }

                $batchMessages = [];
                foreach ($messages['messages'] as $message) {
                    if (isset($message['_']) && $message['_'] === 'message' && isset($message['message']) && !empty($message['message'])) {
                        $batchMessages[] = [
                            'id' => $message['id'],
                            'text' => $message['message'],
                            'date' => $message['date'] ?? time(),
                        ];

                        // Update offset_id to the last message ID for next batch
                        $offsetId = $message['id'];
                    }
                }

                if (empty($batchMessages)) {
                    // No valid messages in this batch
                    break;
                }

                $result = array_merge($result, $batchMessages);
                $totalFetched += count($batchMessages);

                // If we got less than requested, there are no more messages
                if (count($messages['messages']) < $currentLimit) {
                    break;
                }

                // Small delay to avoid hitting rate limits
                usleep(100000); // 0.1 second
            }

            return $result;
        } catch (\Exception $e) {
            \Log::error('Failed to fetch messages from Telegram: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return [];
        }
    }

    public function isAuthenticated(): bool
    {
        try {
            $this->madelineProto->getSelf();
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
}
