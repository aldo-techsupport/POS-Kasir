<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Branch;

class StaffController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $kasirs = User::where('store_id', $user->store_id)
            ->where('role', 'KASIR')
            ->with('branch')
            ->orderByDesc('created_at')
            ->get();

        $branches = Branch::where('store_id', $user->store_id)->orderBy('created_at')->get();

        return view('staff.index', compact('kasirs', 'branches'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'      => 'required|string|max:255',
            'email'     => 'required|email|unique:users,email',
            'password'  => 'required|min:6',
            'branch_id' => 'required|string',
        ]);

        $user   = Auth::user();
        $branch = Branch::where('id', $request->branch_id)->where('store_id', $user->store_id)->first();

        if (!$branch) {
            return back()->withErrors(['branch_id' => 'Cabang tidak valid.']);
        }

        User::create([
            'name'      => $request->name,
            'email'     => strtolower(trim($request->email)),
            'password'  => Hash::make($request->password),
            'role'      => 'KASIR',
            'store_id'  => $user->store_id,
            'branch_id' => $request->branch_id,
        ]);

        return back()->with('success', 'Kasir berhasil ditambahkan.');
    }
}
