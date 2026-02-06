@extends('layout')

@section('title', 'Dashboard - HUMO Finance')

@section('content')
<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h1 class="text-3xl font-bold text-gray-900">Financial Dashboard</h1>
    </div>

    <!-- Month Navigation -->
    <div class="bg-white shadow rounded-lg">
        <div class="px-4 py-3 flex items-center justify-between">
            <a href="?month={{ $prevMonth->month }}&year={{ $prevMonth->year }}" class="text-indigo-600 hover:text-indigo-800 font-medium">
                ← {{ $prevMonth->format('M Y') }}
            </a>
            <h2 class="text-lg font-semibold text-gray-900">{{ $selectedDate->format('F Y') }}</h2>
            <a href="?month={{ $nextMonth->month }}&year={{ $nextMonth->year }}" class="text-indigo-600 hover:text-indigo-800 font-medium">
                {{ $nextMonth->format('M Y') }} →
            </a>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="p-5">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <span class="text-3xl">💰</span>
                    </div>
                    <div class="ml-5 w-0 flex-1">
                        <dl>
                            <dt class="text-sm font-medium text-gray-500 truncate">Total Balance</dt>
                            <dd class="text-2xl font-semibold text-gray-900">{{ number_format($balance, 0, ',', ' ') }} UZS</dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="p-5">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <span class="text-3xl">📈</span>
                    </div>
                    <div class="ml-5 w-0 flex-1">
                        <dl>
                            <dt class="text-sm font-medium text-gray-500 truncate">Total Income</dt>
                            <dd class="text-2xl font-semibold text-green-600">{{ number_format($totalIncome, 0, ',', ' ') }} UZS</dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="p-5">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <span class="text-3xl">📉</span>
                    </div>
                    <div class="ml-5 w-0 flex-1">
                        <dl>
                            <dt class="text-sm font-medium text-gray-500 truncate">Total Expenses</dt>
                            <dd class="text-2xl font-semibold text-red-600">{{ number_format($totalExpenses, 0, ',', ' ') }} UZS</dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Selected Month -->
    <div class="bg-white shadow rounded-lg">
        <div class="px-4 py-5 sm:p-6">
            <h2 class="text-lg font-medium text-gray-900 mb-4">{{ $selectedDate->format('F Y') }}</h2>
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                <div>
                    <p class="text-sm font-medium text-gray-500">Balance</p>
                    <p class="mt-1 text-xl font-semibold text-gray-900">{{ number_format($thisMonthIncome - $thisMonthExpenses, 0, ',', ' ') }} UZS</p>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500">Income</p>
                    <p class="mt-1 text-xl font-semibold text-green-600">{{ number_format($thisMonthIncome, 0, ',', ' ') }} UZS</p>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500">Expenses</p>
                    <p class="mt-1 text-xl font-semibold text-red-600">{{ number_format($thisMonthExpenses, 0, ',', ' ') }} UZS</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Expenses by Category -->
    @if($expensesByCategory->isNotEmpty())
    <div class="bg-white shadow rounded-lg">
        <div class="px-4 py-5 sm:p-6">
            <h2 class="text-lg font-medium text-gray-900 mb-4">Expenses by Category</h2>
            <div class="space-y-3">
                @foreach($expensesByCategory as $item)
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium text-gray-900">{{ $item->category->name ?? 'Uncategorized' }}</span>
                    <span class="text-sm text-gray-600">{{ number_format($item->total, 0, ',', ' ') }} UZS</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-2">
                    <div class="bg-indigo-600 h-2 rounded-full" style="width: {{ ($item->total / $thisMonthExpenses) * 100 }}%"></div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    <!-- Recent Transactions -->
    <div class="bg-white shadow rounded-lg">
        <div class="px-4 py-5 sm:p-6">
            <h2 class="text-lg font-medium text-gray-900 mb-4">Recent Transactions</h2>
            <div class="space-y-3">
                @forelse($recentTransactions as $transaction)
                <div class="flex items-center justify-between border-b border-gray-200 pb-3">
                    <div class="flex-1">
                        <p class="text-sm font-medium text-gray-900">
                            @if($transaction->type === 'expense') 💸
                            @elseif($transaction->type === 'income') 🎉
                            @elseif($transaction->type === 'withdrawal') 🏧
                            @else ℹ️
                            @endif
                            {{ $transaction->terminal }}
                        </p>
                        <p class="text-xs text-gray-500">
                            @if($transaction->category_id)
                                <a href="{{ route('transactions', ['category_id' => $transaction->category_id]) }}" class="text-indigo-600 hover:text-indigo-800 hover:underline">
                                    {{ $transaction->category->name }}
                                </a>
                            @else
                                <span>Uncategorized</span>
                            @endif
                            • {{ $transaction->transaction_date->format('d.m.Y H:i') }}
                        </p>
                    </div>
                    <div class="text-right">
                        <p class="text-sm font-semibold {{ in_array($transaction->type, ['expense', 'withdrawal']) ? 'text-red-600' : 'text-green-600' }}">
                            {{ in_array($transaction->type, ['expense', 'withdrawal']) ? '-' : '+' }}{{ number_format($transaction->amount, 0, ',', ' ') }} UZS
                        </p>
                    </div>
                </div>
                @empty
                <p class="text-sm text-gray-500">No transactions yet</p>
                @endforelse
            </div>
            @if($recentTransactions->isNotEmpty())
            <div class="mt-4">
                <a href="{{ route('transactions') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">
                    View all transactions →
                </a>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
