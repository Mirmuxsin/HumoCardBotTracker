<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\OpenaiLog;
use App\Models\TerminalCategory;
use App\Models\Transaction;
use Illuminate\Http\Request;

class FinanceController extends Controller
{
    public function dashboard(Request $request)
    {
        // Get month and year from request or default to current
        $month = $request->get('month', now()->month);
        $year = $request->get('year', now()->year);

        $selectedDate = \Carbon\Carbon::createFromDate($year, $month, 1);

        $totalExpenses = Transaction::whereIn('type', ['expense', 'withdrawal'])->sum('amount');
        $totalIncome = Transaction::where('type', 'income')->sum('amount');
        $balance = $totalIncome - $totalExpenses;

        $thisMonthExpenses = Transaction::whereIn('type', ['expense', 'withdrawal'])
            ->whereMonth('transaction_date', $month)
            ->whereYear('transaction_date', $year)
            ->sum('amount');

        $thisMonthIncome = Transaction::where('type', 'income')
            ->whereMonth('transaction_date', $month)
            ->whereYear('transaction_date', $year)
            ->sum('amount');

        $expensesByCategory = Transaction::whereIn('type', ['expense', 'withdrawal'])
            ->whereMonth('transaction_date', $month)
            ->whereYear('transaction_date', $year)
            ->whereNotNull('category_id')
            ->selectRaw('category_id, SUM(amount) as total')
            ->groupBy('category_id')
            ->with('category')
            ->orderByDesc('total')
            ->limit(4)
            ->get();

        $recentTransactions = Transaction::with('category')
            ->whereMonth('transaction_date', $month)
            ->whereYear('transaction_date', $year)
            ->orderBy('transaction_date', 'desc')
            ->limit(20)
            ->get();

        // Get previous and next month for navigation
        $prevMonth = $selectedDate->copy()->subMonth();
        $nextMonth = $selectedDate->copy()->addMonth();

        return view('dashboard', compact(
            'totalExpenses',
            'totalIncome',
            'balance',
            'thisMonthExpenses',
            'thisMonthIncome',
            'expensesByCategory',
            'recentTransactions',
            'selectedDate',
            'prevMonth',
            'nextMonth'
        ));
    }

    public function categories()
    {
        $expenseCategories = Category::where('type', 'expense')->get();
        $incomeCategories = Category::where('type', 'income')->get();

        return view('categories', compact('expenseCategories', 'incomeCategories'));
    }

    public function storeCategory(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:categories',
            'type' => 'required|in:expense,income',
        ]);

        Category::create([
            'name' => $request->name,
            'type' => $request->type,
        ]);

        return redirect()->route('categories')->with('success', 'Category created successfully');
    }

    public function updateCategory(Request $request, Category $category)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:categories,name,' . $category->id,
        ]);

        $category->update(['name' => $request->name]);

        return redirect()->route('categories')->with('success', 'Category updated successfully');
    }

    public function deleteCategory(Category $category)
    {
        $category->delete();
        return redirect()->route('categories')->with('success', 'Category deleted successfully');
    }

    public function terminals()
    {
        $terminals = TerminalCategory::with('category')->orderBy('terminal_name')->get();
        $categories = Category::orderBy('name')->get();

        return view('terminals', compact('terminals', 'categories'));
    }

    public function storeTerminal(Request $request)
    {
        $request->validate([
            'terminal_name' => 'required|string|max:255|unique:terminal_categories',
            'category_id' => 'required|exists:categories,id',
        ]);

        TerminalCategory::create([
            'terminal_name' => $request->terminal_name,
            'category_id' => $request->category_id,
        ]);

        return redirect()->route('terminals')->with('success', 'Terminal mapping created successfully');
    }

    public function updateTerminal(Request $request, TerminalCategory $terminal)
    {
        $request->validate([
            'category_id' => 'required|exists:categories,id',
        ]);

        $terminal->update(['category_id' => $request->category_id]);

        return redirect()->route('terminals')->with('success', 'Terminal mapping updated successfully');
    }

    public function deleteTerminal(TerminalCategory $terminal)
    {
        $terminal->delete();
        return redirect()->route('terminals')->with('success', 'Terminal mapping deleted successfully');
    }

    public function transactions(Request $request)
    {
        $query = Transaction::with('category');

        // Filter by type
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // Filter by category
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // Filter by date range
        if ($request->filled('date_from')) {
            $query->whereDate('transaction_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('transaction_date', '<=', $request->date_to);
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'transaction_date');
        $sortOrder = $request->get('sort_order', 'desc');

        $query->orderBy($sortBy, $sortOrder);

        $transactions = $query->paginate(50)->appends($request->except('page'));

        $categories = Category::orderBy('name')->get();

        return view('transactions', compact('transactions', 'categories'));
    }

    public function updateTransaction(Request $request, Transaction $transaction)
    {
        $request->validate([
            'category_id' => 'nullable|exists:categories,id',
        ]);

        $transaction->update(['category_id' => $request->category_id]);

        return redirect()->route('transactions')->with('success', 'Transaction updated successfully');
    }

    public function openaiStats()
    {
        $totalTokens = OpenaiLog::sum('tokens_used');
        $totalCost = OpenaiLog::sum('cost');
        $requestCount = OpenaiLog::count();

        $recentLogs = OpenaiLog::orderBy('created_at', 'desc')->limit(20)->get();

        return view('openai-stats', compact('totalTokens', 'totalCost', 'requestCount', 'recentLogs'));
    }

    public function apiStats()
    {
        $totalExpenses = Transaction::whereIn('type', ['expense', 'withdrawal'])->sum('amount');
        $totalIncome = Transaction::where('type', 'income')->sum('amount');
        $balance = $totalIncome - $totalExpenses;

        $thisMonthExpenses = Transaction::whereIn('type', ['expense', 'withdrawal'])
            ->whereMonth('transaction_date', now()->month)
            ->whereYear('transaction_date', now()->year)
            ->sum('amount');

        $thisMonthIncome = Transaction::where('type', 'income')
            ->whereMonth('transaction_date', now()->month)
            ->whereYear('transaction_date', now()->year)
            ->sum('amount');

        $expensesByCategory = Transaction::whereIn('type', ['expense', 'withdrawal'])
            ->whereMonth('transaction_date', now()->month)
            ->whereYear('transaction_date', now()->year)
            ->whereNotNull('category_id')
            ->selectRaw('category_id, SUM(amount) as total')
            ->groupBy('category_id')
            ->with('category')
            ->get()
            ->map(function ($item) {
                return [
                    'category' => $item->category->name,
                    'amount' => (float) $item->total,
                ];
            });

        return response()->json([
            'total_balance' => (float) $balance,
            'total_income' => (float) $totalIncome,
            'total_expenses' => (float) $totalExpenses,
            'this_month_income' => (float) $thisMonthIncome,
            'this_month_expenses' => (float) $thisMonthExpenses,
            'expenses_by_category' => $expensesByCategory,
        ]);
    }
}
