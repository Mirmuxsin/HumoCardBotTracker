@extends('layout')

@section('title', 'OpenAI Stats - HUMO Finance')

@section('content')
<div class="space-y-6">
    <h1 class="text-3xl font-bold text-gray-900">🤖 OpenAI Usage Statistics</h1>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="p-5">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <span class="text-3xl">📊</span>
                    </div>
                    <div class="ml-5 w-0 flex-1">
                        <dl>
                            <dt class="text-sm font-medium text-gray-500 truncate">Total Requests</dt>
                            <dd class="text-2xl font-semibold text-gray-900">{{ number_format($requestCount) }}</dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="p-5">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <span class="text-3xl">🎫</span>
                    </div>
                    <div class="ml-5 w-0 flex-1">
                        <dl>
                            <dt class="text-sm font-medium text-gray-500 truncate">Total Tokens</dt>
                            <dd class="text-2xl font-semibold text-gray-900">{{ number_format($totalTokens) }}</dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="p-5">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <span class="text-3xl">💵</span>
                    </div>
                    <div class="ml-5 w-0 flex-1">
                        <dl>
                            <dt class="text-sm font-medium text-gray-500 truncate">Total Cost</dt>
                            <dd class="text-2xl font-semibold text-gray-900">${{ number_format($totalCost, 6) }}</dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if($requestCount > 0)
    <!-- Averages -->
    <div class="bg-white shadow rounded-lg">
        <div class="px-4 py-5 sm:p-6">
            <h2 class="text-lg font-medium text-gray-900 mb-4">Average per Request</h2>
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <p class="text-sm font-medium text-gray-500">Tokens</p>
                    <p class="mt-1 text-xl font-semibold text-gray-900">{{ number_format($totalTokens / $requestCount, 0) }}</p>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500">Cost</p>
                    <p class="mt-1 text-xl font-semibold text-gray-900">${{ number_format($totalCost / $requestCount, 6) }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Logs -->
    <div class="bg-white shadow rounded-lg">
        <div class="px-4 py-5 sm:p-6">
            <h2 class="text-lg font-medium text-gray-900 mb-4">Recent API Calls</h2>
            <div class="space-y-3">
                @foreach($recentLogs as $log)
                <div class="border-b border-gray-200 pb-3">
                    <div class="flex justify-between items-start">
                        <div class="flex-1">
                            <p class="text-xs text-gray-500 mb-1">{{ $log->created_at->format('d.m.Y H:i:s') }}</p>
                            <p class="text-sm font-medium text-gray-900">{{ $log->response }}</p>
                            <p class="text-xs text-gray-600 mt-1">{{ Str::limit($log->prompt, 100) }}</p>
                        </div>
                        <div class="text-right ml-4">
                            <p class="text-xs text-gray-500">{{ number_format($log->tokens_used) }} tokens</p>
                            <p class="text-xs font-medium text-gray-900">${{ number_format($log->cost, 6) }}</p>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
