<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Models\Product;
use App\Models\Branch;
use App\Models\Stock;

class ProductController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $products = Product::where('store_id', $user->store_id)
            ->with('stocks')
            ->orderByDesc('created_at')
            ->get();

        return view('products.index', compact('products'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'  => 'required|string|max:255',
            'sku'   => 'nullable|string|max:100',
            'price' => 'required|integer|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $user = Auth::user();

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');
        }

        $product = Product::create([
            'name'     => $request->name,
            'sku'      => $request->sku ?: null,
            'price'    => (int) $request->price,
            'image'    => $imagePath,
            'store_id' => $user->store_id,
        ]);

        // Buat baris stok 0 untuk semua cabang toko ini
        $branches = Branch::where('store_id', $user->store_id)->pluck('id');
        $stockRows = $branches->map(fn($bid) => [
            'id'         => \Illuminate\Support\Str::ulid()->toBase32(),
            'product_id' => $product->id,
            'branch_id'  => $bid,
            'quantity'   => 0,
        ])->toArray();

        if (!empty($stockRows)) {
            Stock::insert($stockRows);
        }

        return back()->with('success', 'Produk berhasil ditambahkan.');
    }

    public function update(Request $request, string $id)
    {
        $request->validate([
            'name'  => 'required|string|max:255',
            'sku'   => 'nullable|string|max:100',
            'price' => 'required|integer|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $user    = Auth::user();
        $product = Product::where('id', $id)->where('store_id', $user->store_id)->firstOrFail();

        if ($request->hasFile('image')) {
            // Hapus foto lama jika ada
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }
            $product->image = $request->file('image')->store('products', 'public');
        }

        $product->name  = $request->name;
        $product->sku   = $request->sku ?: null;
        $product->price = (int) $request->price;
        $product->save();

        return back()->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(string $id)
    {
        $user = Auth::user();
        $product = Product::where('id', $id)->where('store_id', $user->store_id)->firstOrFail();

        // Hapus foto jika ada
        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        $product->delete();
        return back()->with('success', 'Produk berhasil dihapus.');
    }
}
