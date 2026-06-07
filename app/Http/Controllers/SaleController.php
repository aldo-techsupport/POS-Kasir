<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use App\Models\Sale;

class SaleController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        if (!$user->branch_id) {
            return view('sales.index', ['sales' => collect(), 'noBranch' => true]);
        }

        $sales = Sale::where('branch_id', $user->branch_id)
            ->where('cashier_id', $user->id)
            ->with('items')
            ->orderByDesc('created_at')
            ->take(100)
            ->get();

        return view('sales.index', compact('sales'));
    }
}
