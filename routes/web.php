<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PosController;
use App\Models\Sale;

// Endpoint checkout POS dipakai oleh halaman Kasir Filament (fetch via JS)
Route::middleware(['auth', 'role:KASIR'])->group(function () {
    Route::post('/pos/checkout', [PosController::class, 'checkout'])->name('pos.checkout');
});

// Cetak struk penjualan (ADMIN & KASIR), dengan filter kepemilikan
Route::middleware('auth')->get('/sales/{sale}/print', function (Sale $sale) {
    $user = auth()->user();

    abort_unless(in_array($user->role, ['ADMIN', 'KASIR']), 403);

    if ($user->role === 'ADMIN') {
        abort_unless($sale->branch?->store_id === $user->store_id, 403);
    } elseif ($user->role === 'KASIR') {
        abort_unless($sale->branch_id === $user->branch_id && $sale->cashier_id === $user->id, 403);
    }

    $sale->load(['branch.store', 'cashier', 'items']);

    return view('sale-receipt', compact('sale'));
})->name('sales.print');
