<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\ProgramKeahlian;
use App\Models\TipeUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ManajemenUserController extends Controller
{
    public function index()
    {
        $users = User::with(['programKeahlian', 'tipeUser'])
            ->orderByRaw("CASE role
                WHEN 'admin' THEN 1
                WHEN 'waka' THEN 2
                WHEN 'sarpras' THEN 3
                WHEN 'kepsek' THEN 4
                WHEN 'kaprog' THEN 5
                WHEN 'guru' THEN 6
                WHEN 'operator' THEN 7
                ELSE 8
            END ASC")
            ->orderBy('name', 'asc')
            ->get()
            ->map(fn($u) => [
                'id'               => $u->id,
                'nama'             => $u->name,
                'username'         => $u->username ?: explode('@', $u->email)[0],
                'role'             => $u->role,
                'tipe_user'        => $u->tipeUser?->nama_tipe,
                'tipe_user_id'     => $u->tipe_user_id,
                'email'            => $u->email,
                'status'           => $u->is_active ? 'Aktif' : 'Nonaktif',
                'lastLogin'        => $u->updated_at?->format('Y-m-d H:i'),
                'program_keahlian' => $u->isKoordinatorMapel() 
                                        ? ('Mapel ' . ($u->mapel ?? '-')) 
                                        : ($u->programKeahlian->nama_program_keahlian ?? '-'),
                'mapel'            => $u->mapel,
            ]);

        return Inertia::render('ManajemenUser/Index', [
            'usersProp' => $users
        ]);
    }

    public function create()
    {
        $programKeahlians = ProgramKeahlian::all();
        $tipeUsers        = TipeUser::all();
        $gurus            = \App\Models\Guru::orderBy('nama', 'asc')->get();
        return Inertia::render('ManajemenUser/Create', [
            'programKeahliansProp' => $programKeahlians,
            'tipeUsersProp'        => $tipeUsers,
            'gurusProp'            => $gurus,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama'                => 'required|string|max:255',
            'username'            => 'required|string|max:100|alpha_dash|unique:user,username',
            'email'               => 'required|string|email|max:255|unique:user,email',
            'password'            => 'required|string|min:8|confirmed',
            'role'                => 'required|string|in:admin,waka,kepsek,kaprog,operator,guru',
            'status'              => 'required|string|in:Aktif,Nonaktif',
            'tipe_user_id'        => 'nullable|exists:tipe_users,id',
            'program_keahlian_id' => 'nullable|exists:program_keahlian,id',
            'mapel'               => 'nullable|string|max:100',
        ], [
            'username.required'   => 'Username wajib diisi.',
            'username.unique'     => 'Username ini sudah digunakan, silakan pilih username lain.',
            'username.alpha_dash' => 'Username hanya boleh berupa huruf, angka, tanda hubung (-) dan garis bawah (_).',
        ]);

        if ($validated['role'] === 'operator' && empty($validated['tipe_user_id'])) {
            throw ValidationException::withMessages([
                'tipe_user_id' => 'Tipe Operator wajib dipilih untuk role Operator.'
            ]);
        }

        if ($validated['role'] === 'kaprog' && empty($validated['program_keahlian_id'])) {
            throw ValidationException::withMessages([
                'program_keahlian_id' => 'Program Keahlian wajib diisi untuk role Kaprog.'
            ]);
        }

        if (!empty($validated['tipe_user_id'])) {
            $tipe = TipeUser::find($validated['tipe_user_id']);
            if ($tipe && $tipe->nama_tipe === 'Koordinator Mapel' && empty($validated['mapel'])) {
                throw ValidationException::withMessages([
                    'mapel' => 'Mata Pelajaran wajib diisi untuk Koordinator Mapel.'
                ]);
            }
        }

        if ($validated['role'] === 'kaprog') {
            $existingKaprog = User::where('role', 'kaprog')
                ->where('program_keahlian_id', $validated['program_keahlian_id'])
                ->where('is_active', true)
                ->exists();

            if ($existingKaprog) {
                throw ValidationException::withMessages([
                    'program_keahlian_id' => 'Program Keahlian ini sudah memiliki Kaprog yang aktif.'
                ]);
            }
        }

        User::create([
            'name'                => $validated['nama'],
            'username'            => strtolower(trim($validated['username'])),
            'email'               => $validated['email'],
            'password'            => Hash::make($validated['password']),
            'role'                => $validated['role'],
            'tipe_user_id'        => in_array($validated['role'], ['guru', 'operator']) && !empty($validated['tipe_user_id']) ? $validated['tipe_user_id'] : null,
            'is_active'           => $validated['status'] === 'Aktif',
            'program_keahlian_id' => $validated['role'] === 'kaprog' ? ($validated['program_keahlian_id'] ?? null) : null,
            'mapel'               => $validated['role'] === 'guru' ? ($validated['mapel'] ?? null) : null,
            'email_verified_at'   => now(), // Admin created users are instantly verified
        ]);

        return redirect()->route('user.index')->with('success', 'User berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $user             = User::with(['programKeahlian', 'tipeUser'])->findOrFail($id);
        $programKeahlians = ProgramKeahlian::all();
        $tipeUsers        = TipeUser::all();
        $gurus            = \App\Models\Guru::orderBy('nama', 'asc')->get();
        return Inertia::render('ManajemenUser/Edit', [
            'userProp'             => $user,
            'id'                   => $id,
            'programKeahliansProp' => $programKeahlians,
            'tipeUsersProp'        => $tipeUsers,
            'gurusProp'            => $gurus,
        ]);
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'nama'                => 'required|string|max:255',
            'username'            => 'required|string|max:100|alpha_dash|unique:user,username,' . $user->id,
            'email'               => 'required|string|email|max:255|unique:user,email,' . $user->id,
            'password'            => 'nullable|string|min:8|confirmed',
            'role'                => 'required|string|in:admin,waka,kepsek,kaprog,operator,guru',
            'status'              => 'required|string|in:Aktif,Nonaktif',
            'tipe_user_id'        => 'nullable|exists:tipe_users,id',
            'program_keahlian_id' => 'nullable|exists:program_keahlian,id',
            'mapel'               => 'nullable|string|max:100',
        ], [
            'username.required'   => 'Username wajib diisi.',
            'username.unique'     => 'Username ini sudah digunakan, silakan pilih username lain.',
            'username.alpha_dash' => 'Username hanya boleh berupa huruf, angka, tanda hubung (-) dan garis bawah (_).',
        ]);

        if ($validated['role'] === 'operator' && empty($validated['tipe_user_id'])) {
            throw ValidationException::withMessages([
                'tipe_user_id' => 'Tipe Operator wajib dipilih untuk role Operator.'
            ]);
        }

        if ($validated['role'] === 'kaprog' && empty($validated['program_keahlian_id'])) {
            throw ValidationException::withMessages([
                'program_keahlian_id' => 'Program Keahlian wajib diisi untuk role Kaprog.'
            ]);
        }

        if (!empty($validated['tipe_user_id'])) {
            $tipe = TipeUser::find($validated['tipe_user_id']);
            if ($tipe && $tipe->nama_tipe === 'Koordinator Mapel' && empty($validated['mapel'])) {
                throw ValidationException::withMessages([
                    'mapel' => 'Mata Pelajaran wajib diisi untuk Koordinator Mapel.'
                ]);
            }
        }

        $updateData = [
            'name'                => $validated['nama'],
            'username'            => strtolower(trim($validated['username'])),
            'email'               => $validated['email'],
            'role'                => $validated['role'],
            'tipe_user_id'        => in_array($validated['role'], ['guru', 'operator']) && !empty($validated['tipe_user_id']) ? $validated['tipe_user_id'] : null,
            'is_active'           => $validated['status'] === 'Aktif',
            'program_keahlian_id' => $validated['role'] === 'kaprog' ? ($validated['program_keahlian_id'] ?? null) : null,
            'mapel'               => $validated['role'] === 'guru' ? ($validated['mapel'] ?? null) : null,
        ];

        // Proteksi role admin & waka agar paten
        if (in_array($user->role, ['admin', 'waka', 'sarpras']) && $validated['role'] !== $user->role) {
            $updateData['role'] = $user->role; // Paksa kembali ke role semula
        }

        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->update($updateData);

        return redirect()->route('user.index')->with('success', 'User berhasil diperbarui.');
    }

    public function toggleStatus($id)
    {
        $user = User::findOrFail($id);
        
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        if (in_array($user->role, ['admin', 'waka', 'sarpras'])) {
            return back()->with('error', 'Akun dengan role Admin dan Waka Sarpras bersifat paten dan statusnya tidak dapat diubah dari sini.');
        }

        $user->is_active = !$user->is_active;
        $user->save();

        $status = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return redirect()->route('user.index')->with('success', "User berhasil $status.");
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }
        if (in_array($user->role, ['admin', 'waka', 'sarpras'])) {
            return back()->with('error', 'Akun dengan role Admin dan Waka Sarpras bersifat paten dan tidak dapat dihapus.');
        }

        try {
            $user->delete();
            return redirect()->route('user.index')->with('success', 'User berhasil dihapus.');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus user: ' . $e->getMessage());
        }
    }
}

