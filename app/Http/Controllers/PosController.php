<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Stock;
use App\Helpers\PosHelper;

class PosController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        if (!$user->branch_id) {
            return view('pos.index', ['products' => collect(), 'noBranch' => true, 'user' => $user]);
        }

        $products = Product::where('store_id', $user->store_id)
            ->orderBy('name')
            ->with(['stocks' => fn($q) => $q->where('branch_id', $user->branch_id)])
            ->get()
            ->map(fn($p) => [
                'id'    => $p->id,
                'name'  => $p->name,
                'sku'   => $p->sku,
                'price' => $p->price,
                'stock' => $p->stocks->first()?->quantity ?? 0,
                'image' => $p->image ? \Illuminate\Support\Facades\Storage::url($p->image) : null,
            ]);

        return view('pos.index', compact('products', 'user'));
    }

    public function checkout(Request $request)
    {
        $request->validate([
            'items'       => 'required|array|min:1',
            'items.*.id'  => 'required|string',
            'items.*.qty' => 'required|integer|min:1',
            'paid'        => 'required|integer|min:0',
        ]);

        $user     = Auth::user();
        $branchId = $user->branch_id;

        if (!$branchId) {
            return response()->json(['ok' => false, 'error' => 'Kasir belum punya cabang.'], 422);
        }

        try {
            $result = DB::transaction(function () use ($request, $user, $branchId) {
                $total     = 0;
                $lineItems = [];

                foreach ($request->items as $item) {
                    $qty = (int) $item['qty'];
                    if ($qty <= 0) continue;

                    $product = Product::find($item['id']);
                    if (!$product || $product->store_id !== $user->store_id) {
                        throw new \Exception('Produk tidak valid.');
                    }

                    $stock = Stock::where('product_id', $product->id)
                        ->where('branch_id', $branchId)
                        ->lockForUpdate()
                        ->first();

                    $available = $stock?->quantity ?? 0;
                    if ($available < $qty) {
                        throw new \Exception("Stok \"{$product->name}\" tidak cukup (sisa {$available}).");
                    }

                    $subtotal = $product->price * $qty;
                    $total   += $subtotal;
                    $lineItems[] = [
                        'product_id' => $product->id,
                        'name'       => $product->name,
                        'price'      => $product->price,
                        'qty'        => $qty,
                        'subtotal'   => $subtotal,
                    ];

                    $stock->decrement('quantity', $qty);
                }

                if (empty($lineItems)) throw new \Exception('Keranjang kosong.');

                $paid = (int) $request->paid;
                if ($paid < $total) throw new \Exception('Pembayaran kurang dari total.');

                $sale = Sale::create([
                    'invoice'    => PosHelper::genInvoice(),
                    'branch_id'  => $branchId,
                    'cashier_id' => $user->id,
                    'total'      => $total,
                    'paid'       => $paid,
                    'change'     => $paid - $total,
                ]);

                foreach ($lineItems as $line) {
                    SaleItem::create(array_merge($line, ['sale_id' => $sale->id]));
                }

                return ['invoice' => $sale->invoice, 'total' => $total, 'change' => $paid - $total];
            });

            return response()->json(['ok' => true, ...$result]);
        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }
}
