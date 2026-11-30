<?php

namespace App\Http\Controllers;

use App\Models\TipeUser;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TipeUserController extends Controller
{
    public function index()
    {
        $tipeUsers = TipeUser::withCount('users')
            ->orderBy('id', 'asc')
            ->get();

        return Inertia::render('Pengaturan/TipeUser/Index', [
            'tipeUsers'            => $tipeUsers,
            'availablePermissions' => TipeUser::getAvailablePermissions(),
        ]);
    }

    public function create()
    {
        return Inertia::render('Pengaturan/TipeUser/Create', [
            'availablePermissions' => TipeUser::getAvailablePermissions(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'role_utama'    => 'required|string|in:guru,operator',
            'nama_tipe'     => 'required|string|max:255|unique:tipe_users,nama_tipe',
            'deskripsi'     => 'nullable|string',
            'permissions'   => 'nullable|array',
            'permissions.*' => 'string',
        ], [
            'role_utama.required' => 'Role utama wajib dipilih.',
            'nama_tipe.required'  => 'Nama tipe user wajib diisi.',
            'nama_tipe.unique'    => 'Nama tipe user ini sudah terdaftar.',
        ]);

        TipeUser::create([
            'role_utama'  => $validated['role_utama'],
            'nama_tipe'   => $validated['nama_tipe'],
            'deskripsi'   => $validated['deskripsi'] ?? null,
            'permissions' => array_values(array_unique($validated['permissions'] ?? [])),
        ]);

        return redirect()->route('tipe-user.index')->with('success', 'Tipe User berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $tipeUser = TipeUser::withCount('users')->findOrFail($id);

        return Inertia::render('Pengaturan/TipeUser/Edit', [
            'tipeUser'             => $tipeUser,
            'availablePermissions' => TipeUser::getAvailablePermissions(),
        ]);
    }

    public function update(Request $request, $id)
    {
        $tipeUser = TipeUser::findOrFail($id);

        $validated = $request->validate([
            'role_utama'    => 'required|string|in:guru,operator',
            'nama_tipe'     => 'required|string|max:255|unique:tipe_users,nama_tipe,' . $tipeUser->id,
            'deskripsi'     => 'nullable|string',
            'permissions'   => 'nullable|array',
            'permissions.*' => 'string',
        ], [
            'role_utama.required' => 'Role utama wajib dipilih.',
            'nama_tipe.required'  => 'Nama tipe user wajib diisi.',
            'nama_tipe.unique'    => 'Nama tipe user ini sudah terdaftar.',
        ]);

        $tipeUser->update([
            'role_utama'  => $validated['role_utama'],
            'nama_tipe'   => $validated['nama_tipe'],
            'deskripsi'   => $validated['deskripsi'] ?? null,
            'permissions' => array_values(array_unique($validated['permissions'] ?? [])),
        ]);

        return redirect()->route('tipe-user.index')->with('success', 'Tipe User berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $tipeUser = TipeUser::withCount('users')->findOrFail($id);

        if ($tipeUser->role_utama === 'guru') {
            // Pengguna dengan role guru yang terhubung dialihkan menjadi Guru murni (tanpa tugas tambahan)
            \App\Models\User::where('tipe_user_id', $tipeUser->id)->update(['tipe_user_id' => null]);
            $tipeUser->delete();

            return redirect()->route('tipe-user.index')->with('success', 'Tipe User berhasil dihapus. Semua akun Guru terkait kini dialihkan sebagai Guru murni.');
        }

        if ($tipeUser->users_count > 0) {
            return back()->with('error', "Tipe user ini tidak dapat dihapus karena masih digunakan oleh {$tipeUser->users_count} pengguna.");
        }

        $tipeUser->delete();

        return redirect()->route('tipe-user.index')->with('success', 'Tipe User berhasil dihapus.');
    }
}
