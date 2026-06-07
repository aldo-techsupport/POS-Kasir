<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Branch;
use App\Models\Product;
use App\Models\Stock;

class StockController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $branches = Branch::where('store_id', $user->store_id)->orderBy('created_at')->get();

        if ($branches->isEmpty()) {
            return view('stock.index', compact('branches'))->with('products', collect())->with('activeBranch', null);
        }

        $activeBranchId = $request->get('branch', $branches->first()->id);
        $activeBranch   = $branches->firstWhere('id', $activeBranchId);

        $products = Product::where('store_id', $user->store_id)
            ->orderBy('name')
            ->with(['stocks' => fn($q) => $q->where('branch_id', $activeBranchId)])
            ->get();

        return view('stock.index', compact('branches', 'activeBranch', 'activeBranchId', 'products'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'product_id' => 'required|string',
            'branch_id'  => 'required|string',
            'quantity'   => 'required|integer|min:0',
        ]);

        $user = Auth::user();
        $product = Product::where('id', $request->product_id)->where('store_id', $user->store_id)->first();
        $branch  = Branch::where('id', $request->branch_id)->where('store_id', $user->store_id)->first();

        if (!$product || !$branch) {
            return back()->withErrors(['error' => 'Data tidak valid.']);
        }

        Stock::updateOrCreate(
            ['product_id' => $request->product_id, 'branch_id' => $request->branch_id],
            ['quantity' => (int) $request->quantity]
        );

        return back()->with('success', 'Stok diperbarui.');
    }
}
