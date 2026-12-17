<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function index()
    {
        $summary = User::query()->selectRaw('COUNT(*) AS total')
            ->selectRaw("SUM(CASE WHEN role = 'Admin' THEN 1 ELSE 0 END) AS admins")
            ->selectRaw('SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS active')->first();

        return view('users.sso', [
            'users' => User::orderBy('name')->paginate(30)->withQueryString(),
            'summary' => $summary,
        ]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate(['role' => 'required|in:View,Admin', 'is_active' => 'required|boolean']);
        if ($request->user()->is($user) && ($data['role'] !== 'Admin' || !$data['is_active'])) {
            return back()->withErrors(['user' => 'Admin tidak dapat menonaktifkan atau menurunkan akses akun sendiri.']);
        }
        $user->update($data);
        return back()->with('status', 'Akses pengguna berhasil disimpan.');
    }
}
