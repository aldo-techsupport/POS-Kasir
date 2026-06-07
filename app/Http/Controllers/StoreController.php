<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\Store;
use App\Models\User;

class StoreController extends Controller
{
    public function index()
    {
        $stores = Store::with(['users' => fn($q) => $q->where('role', 'ADMIN')])
            ->withCount(['branches', 'products'])
            ->orderByDesc('created_at')
            ->get();

        return view('stores.index', compact('stores'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'          => 'required|string|max:255',
            'address'       => 'nullable|string|max:255',
            'adminName'     => 'required|string|max:255',
            'adminEmail'    => 'required|email|unique:users,email',
            'adminPassword' => 'required|min:6',
        ]);

        $storeModel = Store::create([
            'name'    => $request->name,
            'address' => $request->address ?: null,
        ]);

        User::create([
            'name'     => $request->adminName,
            'email'    => strtolower(trim($request->adminEmail)),
            'password' => Hash::make($request->adminPassword),
            'role'     => 'ADMIN',
            'store_id' => $storeModel->id,
        ]);

        return back()->with('success', 'Toko berhasil dibuat.');
    }
}
