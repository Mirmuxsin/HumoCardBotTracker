<?php

namespace App\Console\Commands;

use App\Services\TelegramClientService;
use Illuminate\Console\Command;

class AuthenticateTelegram extends Command
{
    protected $signature = 'humo:auth';
    protected $description = 'Authenticate with Telegram to fetch messages';

    public function handle()
    {
        $this->info('Starting Telegram authentication...');
        $this->warn('You will need your phone number and the code sent by Telegram.');

        try {
            $telegramClient = new TelegramClientService();
            $telegramClient->start();

            $this->info('Authentication successful!');
            return 0;
        } catch (\Exception $e) {
            $this->error('Authentication failed: ' . $e->getMessage());
            return 1;
        }
    }
}
