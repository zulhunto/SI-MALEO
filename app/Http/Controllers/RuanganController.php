<?php

namespace App\Http\Controllers;

use App\Models\Ruangan;
use App\Models\Aset;
use App\Models\ProgramKeahlian;
use App\Exports\RuanganExport;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;

class RuanganController extends Controller
{
    public function index()
    {
        if (!in_array(auth()->user()->role, ['admin', 'sarpras', 'operator', 'waka'])) abort(403);

        $ruangans = Ruangan::with(['programKeahlian'])
            ->withCount('asets')
            ->get()
            ->map(fn($r) => [
                'id'         => $r->id,
                'kode'       => $r->kode_ruangan,
                'nama'       => $r->nama_ruangan,
                'jenis'      => str_contains($r->kode_ruangan, '-KEL-') ? 'Kelas' : (
                                str_contains($r->kode_ruangan, '-LAB-') ? 'Lab' : (
                                str_contains($r->kode_ruangan, '-BEN-') ? 'Bengkel' : 'Umum'
                                )),
                'kapasitas'  => $r->kapasitas ?? 0,
                'lokasi'     => $r->lantai ?? '-',
                'status'     => ucwords($r->status),
                'jumlahAset' => $r->asets_count,
            ]);

        return Inertia::render('Ruangan/Index', [
            'ruangansProp' => $ruangans
        ]);
    }

    public function export(Request $request)
    {
        if (!in_array(auth()->user()->role, ['admin', 'sarpras', 'operator', 'waka'])) abort(403);

        $type = $request->query('type', 'excel');
        
        if ($type === 'pdf') {
            $query = Ruangan::with(['programKeahlian'])->withCount('asets');

            if ($request->filled('status')) {
                $status = strtolower($request->query('status'));
                $query->where('status', $status);
            }
            if ($request->filled('search')) {
                $s = $request->query('search');
                $query->where(function ($q) use ($s) {
                    $q->where('nama_ruangan', 'like', "%{$s}%")
                      ->orWhere('kode_ruangan', 'like', "%{$s}%")
                      ->orWhere('lantai', 'like', "%{$s}%");
                });
            }

            $ruangans = $query->orderBy('id')->get();
            $pdf = Pdf::loadView('exports.ruangan-pdf', compact('ruangans'))->setPaper('a4', 'landscape');
            return $pdf->download('laporan-ruangan.pdf');
        }
        
        return Excel::download(new RuanganExport($request), 'laporan-ruangan.xlsx');
    }

    public function create()
    {
        if (!in_array(auth()->user()->role, ['admin', 'sarpras', 'operator', 'waka'])) abort(403);


        $programKeahlians = ProgramKeahlian::select('id', 'nama_program_keahlian')->orderBy('nama_program_keahlian')->get();
        $gurus = \App\Models\Guru::select('id', 'nama')->orderBy('nama')->get();
        
        return Inertia::render('Ruangan/Create', [
            'programKeahliansProp' => $programKeahlians,
            'gurusProp' => $gurus,
        ]);
    }

    public function store(Request $request)
    {
        if (!in_array(auth()->user()->role, ['admin', 'sarpras', 'operator', 'waka'])) abort(403);


        $request->validate([
            'nama'                => 'required|string|max:255',
            'jenis_ruangan'       => 'required|string|max:255',
            'program_keahlian_id' => 'nullable|exists:program_keahlian,id',
            'guru_id'             => 'nullable|exists:guru,id',
            'kapasitas'           => 'nullable|integer|min:1',
            'lantai'              => 'nullable|string|max:100',
            'fasilitas'           => 'nullable|array',
            'foto'                => 'nullable|image|mimes:jpeg,png,jpg|max:200',
        ]);

        $prefix = strtoupper(substr($request->jenis_ruangan ?? 'UMM', 0, 3));
        
        $lastRuangan = Ruangan::where('kode_ruangan', 'like', 'RNG-' . $prefix . '-%')
                              ->orderByRaw('CAST(SUBSTRING_INDEX(kode_ruangan, "-", -1) AS UNSIGNED) DESC')
                              ->first();
                              
        if ($lastRuangan) {
            $parts = explode('-', $lastRuangan->kode_ruangan);
            $lastNum = (int) end($parts);
            $nextNum = $lastNum + 1;
        } else {
            $nextNum = 1;
        }
        
        $kodeRuangan = 'RNG-' . $prefix . '-' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);

        $fotoPath = null;
        if ($request->hasFile('foto')) {
            $fotoPath = $request->file('foto')->store('ruangan', 'public');
        }

        Ruangan::create([
            'nama_ruangan'        => $request->nama,
            'kode_ruangan'        => $kodeRuangan,
            'program_keahlian_id' => $request->program_keahlian_id ?: null,
            'guru_id'             => $request->guru_id ?: null,
            'kapasitas'           => $request->kapasitas ?: null,
            'lantai'              => $request->lantai,
            'status'              => 'tersedia',
            'fasilitas'           => $request->fasilitas ?? [],
            'foto'                => $fotoPath,
            'bisa_dipinjam'       => true,
            'jenis_ruangan'       => 'fasilitas',
        ]);

        return redirect()->route('ruangan.index')->with('success', 'Ruangan berhasil ditambahkan.');
    }

    public function show($id)
    {
        if (!in_array(auth()->user()->role, ['admin', 'sarpras', 'operator', 'waka'])) abort(403);

        $ruangan = Ruangan::with(['programKeahlian', 'asets'])->findOrFail($id);

        $asets = $ruangan->asets->map(fn($a) => [
            'id'      => $a->id,
            'kode'    => $a->kode_aset ?? $a->kode_barang ?? '-',
            'nama'    => $a->nama_aset,
            'jumlah'  => (int)($a->jumlah ?? 1),
            'kondisi' => ucwords(str_replace('_', ' ', $a->kondisi ?? $a->kondisi_barang ?? 'Baik')),
            'kategori'=> $a->kategori ?? '-',
        ]);

        $guru = \App\Models\Guru::find($ruangan->guru_id);

        $totalAset = (int) $ruangan->asets->sum('jumlah');
        if ($totalAset === 0 && $ruangan->asets->count() > 0) {
            $totalAset = $ruangan->asets->count();
        }

        $totalRusak = (int) $ruangan->asets->filter(function($a) {
            $k = strtolower($a->kondisi ?? $a->kondisi_barang ?? '');
            return str_contains($k, 'rusak');
        })->sum('jumlah');

        $fotoUrl = null;
        if ($ruangan->foto) {
            $fotoUrl = filter_var($ruangan->foto, FILTER_VALIDATE_URL) 
                ? $ruangan->foto 
                : asset('storage/' . $ruangan->foto);
        }

        return Inertia::render('Ruangan/Detail', [
            'id'          => $id,
            'ruanganProp' => [
                'id'               => $ruangan->id,
                'kode'             => $ruangan->kode_ruangan,
                'nama'             => $ruangan->nama_ruangan,
                'kapasitas'        => (int)($ruangan->kapasitas ?? 0),
                'lantai'           => $ruangan->lantai ?? '-',
                'status'           => ucwords($ruangan->status ?? 'tersedia'),
                'fasilitas'        => $ruangan->fasilitas ?? [],
                'program_keahlian' => $ruangan->programKeahlian->nama_program_keahlian ?? '-',
                'penanggung_jawab' => $guru->nama ?? '-',
                'foto'             => $fotoUrl,
                'jumlahAset'      => $totalAset,
                'jumlahAsetRusak' => $totalRusak,
                'jenis'            => $ruangan->jenis_ruangan ? ucwords($ruangan->jenis_ruangan) : 'Fasilitas Ruangan',
                'lokasi'           => $ruangan->lantai ? $ruangan->lantai : 'SMKN 1 Gorontalo',
                'gedung'           => $ruangan->programKeahlian?->nama_program_keahlian ?? 'Gedung Utama',
            ],
            'asetsProp' => $asets,
        ]);
    }

    public function edit($id)
    {
        if (!in_array(auth()->user()->role, ['admin', 'sarpras', 'operator', 'waka'])) abort(403);


        $ruangan          = Ruangan::findOrFail($id);
        $programKeahlians = ProgramKeahlian::select('id', 'nama_program_keahlian')->orderBy('nama_program_keahlian')->get();
        $gurus = \App\Models\Guru::select('id', 'nama')->orderBy('nama')->get();

        return Inertia::render('Ruangan/Edit', [
            'id'                   => $id, 
            'ruanganProp'          => $ruangan,
            'programKeahliansProp' => $programKeahlians,
            'gurusProp'            => $gurus,
        ]);
    }

    public function update(Request $request, $id)
    {
        if (!in_array(auth()->user()->role, ['admin', 'sarpras', 'operator', 'waka'])) abort(403);


        $ruangan = Ruangan::findOrFail($id);

        $request->validate([
            'nama'                => 'required|string|max:255',
            'jenis_ruangan'       => 'required|string|max:255',
            'program_keahlian_id' => 'nullable|exists:program_keahlian,id',
            'guru_id'             => 'nullable|exists:guru,id',
            'kapasitas'           => 'nullable|integer|min:1',
            'lantai'              => 'nullable|string|max:100',
            'fasilitas'           => 'nullable|array',
        ]);

        // Keep existing kode or maybe update it, usually don't update kode
        $ruangan->update([
            'nama_ruangan'        => $request->nama,
            'program_keahlian_id' => $request->program_keahlian_id ?: null,
            'guru_id'             => $request->guru_id ?: null,
            'kapasitas'           => $request->kapasitas ?: null,
            'lantai'              => $request->lantai,
            'fasilitas'           => $request->fasilitas ?? [],
            'bisa_dipinjam'       => true,
            'jenis_ruangan'       => 'fasilitas',
        ]);
        
        return redirect()->route('ruangan.detail', $id)->with('success', 'Ruangan berhasil diupdate.');
    }

    public function destroy($id)
    {
        if (!in_array(auth()->user()->role, ['admin', 'sarpras', 'operator', 'waka'])) abort(403);


        $ruangan = Ruangan::findOrFail($id);
        if ($ruangan->asets()->count() > 0) {
            return redirect()->route('ruangan.index')->with('error', 'Ruangan tidak dapat dihapus karena masih memuat aset.');
        }
        $ruangan->delete();
        return redirect()->route('ruangan.index')->with('success', 'Ruangan berhasil dihapus.');
    }
}
