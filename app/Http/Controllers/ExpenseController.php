<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Expense;
use App\Models\Branch;

class ExpenseController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $expenses = Expense::whereHas('branch', fn($q) => $q->where('store_id', $user->store_id))
            ->with('branch')
            ->orderByDesc('created_at')
            ->take(100)
            ->get();

        $branches = Branch::where('store_id', $user->store_id)->orderBy('created_at')->get();
        $total    = Expense::whereHas('branch', fn($q) => $q->where('store_id', $user->store_id))->sum('amount');

        return view('expenses.index', compact('expenses', 'branches', 'total'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'branch_id' => 'required|string',
            'category'  => 'required|in:Modal,Gaji,Operasional,Lainnya',
            'amount'    => 'required|integer|min:1',
            'note'      => 'nullable|string|max:255',
        ]);

        $user   = Auth::user();
        $branch = Branch::where('id', $request->branch_id)->where('store_id', $user->store_id)->first();

        if (!$branch) {
            return back()->withErrors(['branch_id' => 'Cabang tidak valid.']);
        }

        Expense::create([
            'branch_id' => $request->branch_id,
            'category'  => $request->category,
            'note'      => $request->note ?: null,
            'amount'    => (int) $request->amount,
        ]);

        return back()->with('success', 'Pengeluaran berhasil dicatat.');
    }
}
