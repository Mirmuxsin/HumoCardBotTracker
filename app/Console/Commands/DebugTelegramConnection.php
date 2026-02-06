<?php

namespace App\Console\Commands;

use danog\MadelineProto\API;
use danog\MadelineProto\Settings;
use Illuminate\Console\Command;

class DebugTelegramConnection extends Command
{
    protected $signature = 'humo:debug';
    protected $description = 'Debug Telegram connection and chat access';

    public function handle()
    {
        $this->info('Testing Telegram connection...');

        try {
            $sessionPath = storage_path('app/telegram_session/session.madeline');
            $settings = new Settings();
            $settings->getAppInfo()
                ->setApiId((int)env('TELEGRAM_API_ID'))
                ->setApiHash(env('TELEGRAM_API_HASH'));

            $MadelineProto = new API($sessionPath, $settings);
            $MadelineProto->start();

            $this->info('✓ Authenticated successfully');

            // Get self info
            $self = $MadelineProto->getSelf();
            $this->info('✓ Logged in as: ' . ($self['first_name'] ?? 'Unknown') . ' (@' . ($self['username'] ?? 'no username') . ')');

            // Try to get info about the HUMO bot chat
            $chatId = 856254490;
            $this->info("\nTrying to access chat ID: {$chatId}");

            try {
                $peerInfo = $MadelineProto->getInfo($chatId);
                $this->info('✓ Chat found!');
                $this->line('Chat type: ' . ($peerInfo['type'] ?? 'unknown'));

                // Try to get dialogs to see all chats
                $this->info("\nFetching your dialogs...");
                $dialogs = $MadelineProto->messages->getDialogs(['limit' => 100]);

                $this->info('Found ' . count($dialogs['dialogs']) . ' dialogs');

                // Look for HUMO bot
                $this->info("\nSearching for HUMO Card bot...");
                foreach ($dialogs['chats'] as $chat) {
                    if (isset($chat['id']) && $chat['id'] == $chatId) {
                        $this->info('✓ Found HUMO bot in dialogs!');
                        $this->line(json_encode($chat, JSON_PRETTY_PRINT));
                    }
                    if (isset($chat['title']) && stripos($chat['title'], 'HUMO') !== false) {
                        $this->info('Found chat with HUMO in name: ' . $chat['title'] . ' (ID: ' . $chat['id'] . ')');
                    }
                }

                // Try to fetch messages with direct chat ID
                $this->info("\nTrying to fetch messages from chat {$chatId}...");
                $messages = $MadelineProto->messages->getHistory([
                    'peer' => $chatId,
                    'limit' => 10,
                    'offset_id' => 0,
                    'offset_date' => 0,
                    'add_offset' => 0,
                    'max_id' => 0,
                    'min_id' => 0,
                    'hash' => 0,
                ]);

                $this->info('Fetched ' . count($messages['messages']) . ' messages');

                if (!empty($messages['messages'])) {
                    $this->info("\nFirst 3 message samples:");
                    foreach (array_slice($messages['messages'], 0, 3) as $msg) {
                        $this->line('---');
                        $this->line('Type: ' . ($msg['_'] ?? 'unknown'));
                        $this->line('ID: ' . ($msg['id'] ?? 'unknown'));
                        if (isset($msg['message'])) {
                            $this->line('Text: ' . substr($msg['message'], 0, 150));
                        }
                    }
                } else {
                    $this->warn('No messages found!');
                    $this->line('Full response: ' . json_encode($messages, JSON_PRETTY_PRINT));
                }

            } catch (\Exception $e) {
                $this->error('Failed to access chat: ' . $e->getMessage());
                $this->line($e->getTraceAsString());
            }

            return 0;
        } catch (\Exception $e) {
            $this->error('Error: ' . $e->getMessage());
            $this->line($e->getTraceAsString());
            return 1;
        }
    }
}
