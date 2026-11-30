<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\ProgramKeahlian;
use App\Models\Ruangan;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use App\Imports\GuruImport;

class DataMasterController extends Controller
{
    protected function ensureAdmin()
    {
        if (auth()->user()?->role !== 'admin') {
            abort(403, 'Akses ditolak. Modul Data Master hanya dapat diakses oleh Administrator.');
        }
    }

    public function index(Request $request)
    {
        $this->ensureAdmin();

        $gurus = Guru::orderBy('nama', 'asc')->get();

        $programKeahlians = ProgramKeahlian::withCount(['users', 'asets'])
            ->orderBy('nama_program_keahlian', 'asc')
            ->get();

        $ruangans = Ruangan::with('programKeahlian')
            ->withCount('asets')
            ->orderBy('id', 'desc')
            ->get();

        return Inertia::render('DataMaster/Index', [
            'activeTab'        => $request->query('tab', 'guru'),
            'gurus'            => $gurus,
            'programKeahlians' => $programKeahlians,
            'ruangans'         => $ruangans,
        ]);
    }

    // --- GURU CRUD ---
    public function storeGuru(Request $request)
    {
        $this->ensureAdmin();

        $validated = $request->validate([
            'nama'       => 'required|string|max:255',
        ], [
            'nama.required' => 'Nama Guru wajib diisi.',
        ]);

        Guru::create($validated);

        return redirect()->route('master.index', ['tab' => 'guru'])->with('success', 'Data Guru berhasil ditambahkan.');
    }

    public function updateGuru(Request $request, $id)
    {
        $this->ensureAdmin();

        $guru = Guru::findOrFail($id);

        $validated = $request->validate([
            'nama'       => 'required|string|max:255',
        ], [
            'nama.required' => 'Nama Guru wajib diisi.',
        ]);

        $guru->update($validated);

        return redirect()->route('master.index', ['tab' => 'guru'])->with('success', 'Data Guru berhasil diperbarui.');
    }

    public function destroyGuru($id)
    {
        $this->ensureAdmin();

        $guru = Guru::findOrFail($id);
        $guru->delete();

        return redirect()->route('master.index', ['tab' => 'guru'])->with('success', 'Data Guru berhasil dihapus.');
    }

    public function templateGuru()
    {
        $this->ensureAdmin();

        $export = new class implements FromArray, WithHeadings {
            public function array(): array
            {
                return [
                    ['Budi Santoso'],
                    ['Ani Suryani'],
                ];
            }

            public function headings(): array
            {
                return ['Nama'];
            }
        };

        return Excel::download($export, 'template_import_guru.xlsx');
    }

    public function importGuru(Request $request)
    {
        $this->ensureAdmin();

        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:2048',
        ], [
            'file.required' => 'File harus diunggah.',
            'file.mimes'    => 'Format file harus xlsx, xls, atau csv.',
            'file.max'      => 'Ukuran file maksimal 2MB.',
        ]);

        try {
            Excel::import(new GuruImport, $request->file('file'));
            return redirect()->route('master.index', ['tab' => 'guru'])->with('success', 'Data Guru berhasil diimpor.');
        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
            $failures = $e->failures();
            $messages = [];
            foreach ($failures as $failure) {
                $messages[] = "Baris {$failure->row()}: " . implode(', ', $failure->errors());
            }
            return redirect()->route('master.index', ['tab' => 'guru'])->with('error', 'Gagal mengimpor data. ' . implode(' | ', $messages));
        } catch (\Exception $e) {
            return redirect()->route('master.index', ['tab' => 'guru'])->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    // --- PROGRAM KEAHLIAN CRUD ---
    public function storeProgramKeahlian(Request $request)
    {
        $this->ensureAdmin();

        $validated = $request->validate([
            'nama_program_keahlian'   => 'required|string|max:255',
            'kode_program_keahlian'   => 'nullable|string|max:50|unique:program_keahlian,kode_program_keahlian',
        ], [
            'nama_program_keahlian.required' => 'Nama Program Keahlian wajib diisi.',
            'kode_program_keahlian.unique'   => 'Kode Program Keahlian sudah digunakan.',
        ]);

        if (empty($validated['kode_program_keahlian'])) {
            $words = preg_split('/\s+/', trim($validated['nama_program_keahlian']));
            $code = '';
            foreach ($words as $w) {
                if (!empty($w)) $code .= strtoupper($w[0]);
            }
            if (strlen($code) < 2) {
                $code = strtoupper(substr($validated['nama_program_keahlian'], 0, 3));
            }
            $origCode = $code;
            $counter = 1;
            while (ProgramKeahlian::where('kode_program_keahlian', $code)->exists()) {
                $code = $origCode . $counter;
                $counter++;
            }
            $validated['kode_program_keahlian'] = $code;
        }

        ProgramKeahlian::create($validated);

        return redirect()->route('master.index', ['tab' => 'program-keahlian'])->with('success', 'Program Keahlian berhasil ditambahkan.');
    }

    public function updateProgramKeahlian(Request $request, $id)
    {
        $this->ensureAdmin();

        $pk = ProgramKeahlian::findOrFail($id);

        $validated = $request->validate([
            'nama_program_keahlian'   => 'required|string|max:255',
            'kode_program_keahlian'   => 'required|string|max:50|unique:program_keahlian,kode_program_keahlian,' . $id,
        ], [
            'nama_program_keahlian.required' => 'Nama Program Keahlian wajib diisi.',
            'kode_program_keahlian.required' => 'Kode Program Keahlian wajib diisi.',
            'kode_program_keahlian.unique'   => 'Kode Program Keahlian sudah digunakan.',
        ]);

        $pk->update($validated);

        return redirect()->route('master.index', ['tab' => 'program-keahlian'])->with('success', 'Program Keahlian berhasil diperbarui.');
    }

    public function destroyProgramKeahlian($id)
    {
        $this->ensureAdmin();

        $pk = ProgramKeahlian::findOrFail($id);

        if ($pk->ruangans()->count() > 0 || $pk->asets()->count() > 0 || $pk->users()->count() > 0) {
            return redirect()->route('master.index', ['tab' => 'program-keahlian'])
                ->with('error', 'Program Keahlian tidak dapat dihapus karena masih digunakan oleh data Ruangan, Aset, atau Akun Pengguna.');
        }

        $pk->delete();

        return redirect()->route('master.index', ['tab' => 'program-keahlian'])->with('success', 'Program Keahlian berhasil dihapus.');
    }

    // --- RUANGAN CRUD ---
    public function storeRuangan(Request $request)
    {
        $this->ensureAdmin();

        $validated = $request->validate([
            'nama_ruangan'        => 'required|string|max:255',
            'kode_ruangan'        => 'nullable|string|max:50|unique:ruangan,kode_ruangan',
            'program_keahlian_id' => 'nullable|exists:program_keahlian,id',
            'kapasitas'           => 'nullable|integer|min:1',
            'lantai'              => 'nullable|string|max:100',
            'status'              => 'nullable|in:tersedia,digunakan,perbaikan',
        ], [
            'nama_ruangan.required' => 'Nama Ruangan wajib diisi.',
            'kode_ruangan.unique'   => 'Kode Ruangan sudah digunakan.',
        ]);

        if (empty($validated['kode_ruangan'])) {
            $lastRuangan = Ruangan::orderBy('id', 'desc')->first();
            $nextNum = $lastRuangan ? ($lastRuangan->id + 1) : 1;
            $validated['kode_ruangan'] = 'RNG-' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);
        }

        Ruangan::create([
            'nama_ruangan'        => $validated['nama_ruangan'],
            'kode_ruangan'        => $validated['kode_ruangan'],
            'program_keahlian_id' => $validated['program_keahlian_id'] ?: null,
            'kapasitas'           => $validated['kapasitas'] ?: null,
            'lantai'              => $validated['lantai'] ?: null,
            'status'              => $validated['status'] ?? 'tersedia',
            'jenis_ruangan'       => 'penempatan',
            'bisa_dipinjam'       => false,
        ]);

        return redirect()->route('master.index', ['tab' => 'ruangan'])->with('success', 'Data Ruangan berhasil ditambahkan.');
    }

    public function updateRuangan(Request $request, $id)
    {
        $this->ensureAdmin();

        $ruangan = Ruangan::findOrFail($id);

        if ($ruangan->bisa_dipinjam || $ruangan->jenis_ruangan === 'fasilitas') {
            return redirect()->route('master.index', ['tab' => 'ruangan'])
                ->with('error', 'Ruangan fasilitas yang dapat dipinjam tidak dapat diubah dari Data Master. Silakan kelola melalui Modul Ruangan.');
        }

        $validated = $request->validate([
            'nama_ruangan'        => 'required|string|max:255',
            'kode_ruangan'        => 'required|string|max:50|unique:ruangan,kode_ruangan,' . $id,
            'program_keahlian_id' => 'nullable|exists:program_keahlian,id',
            'kapasitas'           => 'nullable|integer|min:1',
            'lantai'              => 'nullable|string|max:100',
            'status'              => 'nullable|in:tersedia,digunakan,perbaikan',
        ], [
            'nama_ruangan.required' => 'Nama Ruangan wajib diisi.',
            'kode_ruangan.required' => 'Kode Ruangan wajib diisi.',
            'kode_ruangan.unique'   => 'Kode Ruangan sudah digunakan.',
        ]);

        $ruangan->update([
            'nama_ruangan'        => $validated['nama_ruangan'],
            'kode_ruangan'        => $validated['kode_ruangan'],
            'program_keahlian_id' => $validated['program_keahlian_id'] ?: null,
            'kapasitas'           => $validated['kapasitas'] ?: null,
            'lantai'              => $validated['lantai'] ?: null,
            'status'              => $validated['status'] ?? ($ruangan->status ?? 'tersedia'),
            'jenis_ruangan'       => 'penempatan',
            'bisa_dipinjam'       => false,
        ]);

        return redirect()->route('master.index', ['tab' => 'ruangan'])->with('success', 'Data Ruangan berhasil diperbarui.');
    }

    public function destroyRuangan($id)
    {
        $this->ensureAdmin();

        $ruangan = Ruangan::findOrFail($id);

        if ($ruangan->bisa_dipinjam || $ruangan->jenis_ruangan === 'fasilitas') {
            return redirect()->route('master.index', ['tab' => 'ruangan'])
                ->with('error', 'Ruangan fasilitas yang dapat dipinjam tidak dapat dihapus dari Data Master. Silakan kelola melalui Modul Ruangan.');
        }

        if ($ruangan->asets()->count() > 0) {
            return redirect()->route('master.index', ['tab' => 'ruangan'])
                ->with('error', 'Ruangan tidak dapat dihapus karena masih memuat ' . $ruangan->asets()->count() . ' data aset.');
        }

        $ruangan->delete();

        return redirect()->route('master.index', ['tab' => 'ruangan'])->with('success', 'Ruangan berhasil dihapus.');
    }
}
