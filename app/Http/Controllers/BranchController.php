<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Branch;
use App\Models\Stock;
use App\Models\Product;

class BranchController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $branches = Branch::where('store_id', $user->store_id)
            ->withCount(['users', 'sales'])
            ->orderBy('created_at')
            ->get();

        return view('branches.index', compact('branches'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'    => 'required|string|max:255',
            'address' => 'nullable|string|max:255',
        ]);

        $user = Auth::user();
        $branch = Branch::create([
            'name'     => $request->name,
            'address'  => $request->address ?: null,
            'store_id' => $user->store_id,
        ]);

        // Buat baris stok 0 untuk semua produk toko ini
        $products = Product::where('store_id', $user->store_id)->pluck('id');
        $stockRows = $products->map(fn($pid) => [
            'id'         => \Illuminate\Support\Str::ulid()->toBase32(),
            'product_id' => $pid,
            'branch_id'  => $branch->id,
            'quantity'   => 0,
        ])->toArray();

        if (!empty($stockRows)) {
            Stock::insert($stockRows);
        }

        return back()->with('success', 'Cabang berhasil dibuat.');
    }
}
