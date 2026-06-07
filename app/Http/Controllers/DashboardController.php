<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use App\Models\Sale;
use App\Models\Branch;
use App\Models\Product;
use App\Models\Stock;
use App\Models\Store;
use App\Models\User;
use App\Helpers\PosHelper;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $role = $user->role;

        if ($role === 'SUPERADMIN') {
            $data = [
                'stores' => Store::count(),
                'admins' => User::where('role', 'ADMIN')->count(),
                'kasirs' => User::where('role', 'KASIR')->count(),
            ];
            return view('dashboard', compact('data', 'user', 'role'));
        }

        if ($role === 'ADMIN') {
            $storeId = $user->store_id;
            $today = now()->startOfDay();

            $salesToday = Sale::whereHas('branch', fn($q) => $q->where('store_id', $storeId))
                ->where('created_at', '>=', $today)
                ->selectRaw('SUM(total) as total_sum, COUNT(*) as count')
                ->first();

            $totalSales = Sale::whereHas('branch', fn($q) => $q->where('store_id', $storeId))
                ->sum('total');

            $branches = Branch::where('store_id', $storeId)->count();

            $lowStock = Stock::whereHas('branch', fn($q) => $q->where('store_id', $storeId))
                ->where('quantity', '<', 10)
                ->count();

            $data = [
                'salesToday'      => (int) ($salesToday->total_sum ?? 0),
                'salesTodayCount' => (int) ($salesToday->count ?? 0),
                'totalSales'      => (int) $totalSales,
                'branches'        => $branches,
                'lowStock'        => $lowStock,
            ];
            return view('dashboard', compact('data', 'user', 'role'));
        }

        // KASIR
        $branchId = $user->branch_id;
        $data = ['branchId' => $branchId];

        if ($branchId) {
            $today = now()->startOfDay();
            $salesToday = Sale::where('branch_id', $branchId)
                ->where('cashier_id', $user->id)
                ->where('created_at', '>=', $today)
                ->selectRaw('SUM(total) as total_sum, COUNT(*) as count')
                ->first();

            $data['salesToday']      = (int) ($salesToday->total_sum ?? 0);
            $data['salesTodayCount'] = (int) ($salesToday->count ?? 0);
        }

        return view('dashboard', compact('data', 'user', 'role'));
    }
}
