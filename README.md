# HUMO Finance Tracker

A Laravel application that tracks your financial transactions from the HUMO Card Telegram bot, categorizes them using AI, and provides financial insights through a Telegram bot interface.

## Features

- 🔄 Automatically fetches messages from HUMO Card bot via Telegram MTProto
- 🤖 AI-powered transaction categorization using OpenAI
- 📊 Financial statistics and insights
- 💬 Telegram bot interface for viewing and managing finances
- 📈 Track income, expenses, and withdrawals
- 🏷️ Category management with smart terminal mapping
- 💰 OpenAI usage tracking and cost monitoring

## Prerequisites

- PHP 8.2+
- Composer
- SQLite (or any database supported by Laravel)
- Telegram API credentials (api_id and api_hash from https://my.telegram.org)
- Telegram Bot Token (from @BotFather)
- OpenAI API Key (optional, for automatic categorization)

## Installation

1. **Install dependencies:**
```bash
composer install
```

2. **Configure environment variables:**
Edit `.env` file and add:

```env
# Telegram User Account (MTProto) - Get from https://my.telegram.org
TELEGRAM_API_ID=your_api_id
TELEGRAM_API_HASH=your_api_hash

# Telegram Bot - Create bot with @BotFather
TELEGRAM_BOT_TOKEN=your_bot_token

# OpenAI (Optional) - For automatic categorization
OPENAI_API_KEY=your_openai_key
```

3. **Run migrations:**
```bash
php artisan migrate
```

4. **Setup initial categories:**
```bash
php artisan humo:setup-categories
```

5. **Authenticate with Telegram:**
```bash
php artisan humo:auth
```
Follow the prompts to authenticate your Telegram account. You'll need to enter your phone number and the verification code sent by Telegram.

## Usage

### Fetching Transactions

**Manual fetch:**
```bash
php artisan humo:fetch
```

**Automatic fetch (via cron):**
The scheduler is configured to run every minute. Add this to your crontab:
```bash
* * * * * cd /path/to/your/project && php artisan schedule:run >> /dev/null 2>&1
```

### Telegram Bot Commands

Start a chat with your bot and use these commands:

- `/start` - Welcome message and command list
- `/stats` - View financial statistics (total balance, income, expenses, breakdown by category)
- `/categories` - List all expense and income categories
- `/terminals` - View terminal→category mappings
- `/openai` - OpenAI usage statistics (tokens, cost)
- `/recent` - View last 10 transactions

### Setting up Webhook (for production)

If you want to use webhook instead of polling:

```bash
php artisan tinker
```

Then run:
```php
$bot = new \App\Services\TelegramBotService();
$bot->setWebhook('https://yourdomain.com/telegram/webhook');
```

## How It Works

### Transaction Processing Flow

1. **Message Fetching**: The `humo:fetch` command runs every minute and fetches new messages from the HUMO Card bot (chat ID: 856254490)

2. **Message Parsing**: `HumoParserService` parses different transaction types:
   - 💸 To'lov (Payment/Expense)
   - 🎉 To'ldirish (Top-up/Income)
   - 💸 Amaliyot (Operation/Transfer)
   - ℹ️ Karta hisobi o'zgardi (Balance Change)
   - 🏧 Naqd pul yechish (Cash Withdrawal)

3. **Category Detection**:
   - First checks if terminal already has a mapped category
   - If not and OpenAI is configured, asks AI to categorize based on terminal name
   - Saves the mapping for future use
   - Logs OpenAI usage (tokens and cost)

4. **Data Storage**: Transaction is saved with all details including amount, terminal, date, balance, and category

### Database Schema

**transactions**
- Transaction details (type, amount, terminal, card, date, balance)
- Category assignment
- Raw message and Telegram message ID
- AI categorization flag

**categories**
- Name and type (expense/income)

**terminal_categories**
- Terminal name to category mappings (learned from AI)

**openai_logs**
- Token usage and cost tracking per request

**settings**
- Key-value store for app settings

## File Structure

```
app/
├── Console/Commands/
│   ├── AuthenticateTelegram.php   # Telegram authentication
│   ├── FetchHumoMessages.php      # Message fetching
│   └── SetupCategories.php        # Initial category setup
├── Http/Controllers/
│   └── TelegramWebhookController.php
├── Models/
│   ├── Category.php
│   ├── Transaction.php
│   ├── TerminalCategory.php
│   ├── Setting.php
│   └── OpenaiLog.php
└── Services/
    ├── HumoParserService.php           # Message parser
    ├── CategoryDetectionService.php    # AI categorization
    ├── TelegramClientService.php       # MTProto client
    └── TelegramBotService.php          # Bot commands handler
```

## Example Message Formats

The parser handles these HUMO bot message formats:

**Expense:**
```
💸 To'lov
➖ 57.989,00 UZS
📍 OCTOBANK YANDEXEATS
💳 HUMOCARD *8791
🕓 11:07 05.02.2026
💰 10.007.216,98 UZS
```

**Income:**
```
🎉 To'ldirish
➕ 51.897,46 UZS
📍 TBC BALANCE BONUS>Ta
💳 HUMOCARD *1720
🕓 03:33 05.02.2026
💰 8.162.484,73 UZS
```

**Cash Withdrawal:**
```
🏧 Naqd pul yechish
➖ 2.525.000,00 UZS
📍 TOSHKENT SH., KAPIT
💳 HUMOCARD *1720
🕓 17:13 25.01.2026
💰 289.925,27 UZS
```

## Tips

- **Categories**: Edit categories through the database or create a custom command
- **Terminal Mappings**: View and manage through the `/terminals` bot command
- **OpenAI Costs**: Monitor usage with `/openai` command to track AI categorization costs
- **Multiple Cards**: The system tracks which card was used (last 4 digits)
- **Historical Data**: All messages are processed, so past transactions will be imported on first run

## Troubleshooting

**Authentication fails:**
- Ensure TELEGRAM_API_ID and TELEGRAM_API_HASH are correct
- Check you're using the phone number associated with your Telegram account

**No messages fetched:**
- Verify the HUMO bot has sent you messages
- Check the chat ID (856254490) is correct
- Ensure authentication completed successfully

**Categories not auto-assigned:**
- Verify OPENAI_API_KEY is set in .env
- Check OpenAI logs table for errors
- Ensure categories exist (run `php artisan humo:setup-categories`)

**Scheduler not running:**
- Ensure cron is configured correctly
- Check Laravel logs in `storage/logs/`

## Security Notes

- Keep `.env` file secure and never commit it to version control
- Store Telegram session files securely (stored in `storage/app/telegram_session/`)
- Protect your OpenAI API key
- Use HTTPS for webhook endpoint in production

## License

Open-source software for personal finance tracking.
