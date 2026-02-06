<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('type'); // expense, income, withdrawal, balance_change
            $table->decimal('amount', 15, 2);
            $table->string('terminal')->nullable();
            $table->string('card_last_four');
            $table->dateTime('transaction_date');
            $table->decimal('balance_after', 15, 2)->nullable();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->text('raw_message');
            $table->integer('telegram_message_id')->unique();
            $table->boolean('categorized_by_ai')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
