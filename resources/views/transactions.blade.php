@extends('layout')

@section('title', 'Transactions - HUMO Finance')

@section('content')
<div class="space-y-6">
    <h1 class="text-3xl font-bold text-gray-900">Transactions</h1>

    <!-- Filters -->
    <div class="bg-white shadow rounded-lg">
        <div class="px-4 py-5 sm:p-6">
            <form method="GET" action="{{ route('transactions') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Type</label>
                    <select name="type" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm px-3 py-2 border">
                        <option value="">All Types</option>
                        <option value="expense" @if(request('type') == 'expense') selected @endif>Expense</option>
                        <option value="income" @if(request('type') == 'income') selected @endif>Income</option>
                        <option value="withdrawal" @if(request('type') == 'withdrawal') selected @endif>Withdrawal</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Category</label>
                    <select name="category_id" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm px-3 py-2 border">
                        <option value="">All Categories</option>
                        @foreach($categories as $category)
                        <option value="{{ $category->id }}" @if(request('category_id') == $category->id) selected @endif>
                            {{ $category->name }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">From Date</label>
                    <input type="date" name="date_from" value="{{ request('date_from') }}" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm px-3 py-2 border">
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">To Date</label>
                    <input type="date" name="date_to" value="{{ request('date_to') }}" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm px-3 py-2 border">
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Sort By</label>
                    <select name="sort_by" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm px-3 py-2 border">
                        <option value="transaction_date" @if(request('sort_by', 'transaction_date') == 'transaction_date') selected @endif>Date</option>
                        <option value="amount" @if(request('sort_by') == 'amount') selected @endif>Amount</option>
                        <option value="type" @if(request('sort_by') == 'type') selected @endif>Type</option>
                    </select>
                </div>

                <div class="sm:col-span-2 lg:col-span-5 flex gap-2">
                    <select name="sort_order" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm px-3 py-2 border">
                        <option value="desc" @if(request('sort_order', 'desc') == 'desc') selected @endif>Newest First</option>
                        <option value="asc" @if(request('sort_order') == 'asc') selected @endif>Oldest First</option>
                    </select>
                    <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-indigo-700">Apply Filters</button>
                    <a href="{{ route('transactions') }}" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium hover:bg-gray-300">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Transactions List -->
    <div class="bg-white shadow rounded-lg">
        <div class="px-4 py-5 sm:p-6">
            <div class="space-y-3">
                @forelse($transactions as $transaction)
                <div class="flex items-center justify-between border-b border-gray-200 pb-3">
                    <div class="flex-1">
                        <div class="flex items-center gap-2">
                            <span class="text-lg">
                                @if($transaction->type === 'expense') 💸
                                @elseif($transaction->type === 'income') 🎉
                                @elseif($transaction->type === 'withdrawal') 🏧
                                @else ℹ️
                                @endif
                            </span>
                            <div>
                                <p class="text-sm font-medium text-gray-900">{{ $transaction->terminal }}</p>
                                <p class="text-xs text-gray-500">
                                    Card *{{ $transaction->card_last_four }} • {{ $transaction->transaction_date->format('d.m.Y H:i') }}
                                </p>
                            </div>
                        </div>
                        <div class="mt-2 flex items-center gap-2">
                            <select onchange="updateCategory({{ $transaction->id }}, this.value)" class="text-xs rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 px-2 py-1">
                                <option value="">Uncategorized</option>
                                @foreach($categories as $category)
                                <option value="{{ $category->id }}" @if($transaction->category_id == $category->id) selected @endif>
                                    {{ $category->name }}
                                </option>
                                @endforeach
                            </select>
                            @if($transaction->categorized_by_ai)
                            <span class="text-xs text-indigo-600">🤖 AI</span>
                            @endif
                        </div>
                    </div>
                    <div class="text-right ml-4">
                        <p class="text-sm font-semibold {{ in_array($transaction->type, ['expense', 'withdrawal']) ? 'text-red-600' : 'text-green-600' }}">
                            {{ in_array($transaction->type, ['expense', 'withdrawal']) ? '-' : '+' }}{{ number_format($transaction->amount, 0, ',', ' ') }} UZS
                        </p>
                        @if($transaction->balance_after)
                        <p class="text-xs text-gray-500">Balance: {{ number_format($transaction->balance_after, 0, ',', ' ') }} UZS</p>
                        @endif
                    </div>
                </div>
                @empty
                <p class="text-sm text-gray-500">No transactions yet</p>
                @endforelse
            </div>

            @if($transactions->hasPages())
            <div class="mt-4">
                {{ $transactions->links() }}
            </div>
            @endif
        </div>
    </div>
</div>

<script>
function updateCategory(transactionId, categoryId) {
    fetch(`/transactions/${transactionId}`, {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({ category_id: categoryId || null })
    }).then(response => {
        if (response.ok) {
            location.reload();
        }
    });
}
</script>
@endsection
