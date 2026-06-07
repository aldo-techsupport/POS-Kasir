<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use App\Models\Branch;
use App\Models\Sale;
use App\Models\Expense;

class ReportController extends Controller
{
    public function index()
    {
        $user    = Auth::user();
        $storeId = $user->store_id;

        $branches = Branch::where('store_id', $storeId)->orderBy('created_at')->get();

        $salesByBranch = Sale::whereHas('branch', fn($q) => $q->where('store_id', $storeId))
            ->selectRaw('branch_id, SUM(total) as total_sum, COUNT(*) as count')
            ->groupBy('branch_id')
            ->get()
            ->keyBy('branch_id');

        $expensesByBranch = Expense::whereHas('branch', fn($q) => $q->where('store_id', $storeId))
            ->selectRaw('branch_id, SUM(amount) as amount_sum')
            ->groupBy('branch_id')
            ->get()
            ->keyBy('branch_id');

        $totals = Sale::whereHas('branch', fn($q) => $q->where('store_id', $storeId))
            ->selectRaw('SUM(total) as total_sum, COUNT(*) as count')
            ->first();

        $expenseTotal  = Expense::whereHas('branch', fn($q) => $q->where('store_id', $storeId))->sum('amount');
        $revenueTotal  = (int) ($totals->total_sum ?? 0);
        $profit        = $revenueTotal - (int) $expenseTotal;

        $recent = Sale::whereHas('branch', fn($q) => $q->where('store_id', $storeId))
            ->with(['branch', 'cashier', 'items'])
            ->orderByDesc('created_at')
            ->take(10)
            ->get();

        return view('reports.index', compact(
            'branches', 'salesByBranch', 'expensesByBranch',
            'totals', 'expenseTotal', 'revenueTotal', 'profit', 'recent'
        ));
    }
}
