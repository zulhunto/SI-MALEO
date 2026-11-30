<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\Pemeliharaan;
use App\Models\LaporanKerusakan;
use App\Services\NotifikasiService;
use App\Models\User;
use App\Exports\PemeliharaanExport;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;

class PemeliharaanController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'pemeliharaan');

        if ($tab === 'laporan') {
            $laporan = LaporanKerusakan::with(['aset.ruangan', 'ruangan', 'pelapor', 'penangan'])
                ->orderBy('id', 'desc')
                ->get()
                ->map(function ($item) {
                    return [
                        'id'               => $item->id,
                        'kode'             => $item->kode_laporan,
                        'targetTipe'       => $item->target_tipe,
                        'asetId'           => $item->aset_id,
                        'ruanganId'        => $item->ruangan_id,
                        'kodeAset'         => $item->target_tipe === 'ruangan' ? ($item->ruangan->kode_ruangan ?? '-') : ($item->aset->kode_aset ?? '-'),
                        'namaAset'         => $item->target_tipe === 'ruangan' ? ($item->ruangan->nama_ruangan ?? '-') : ($item->aset->nama_aset ?? '-'),
                        'pelapor'          => $item->pelapor->name ?? '-',
                        'pelaporId'        => $item->pelapor_id,
                        'jabatan'          => $item->pelapor->role ?? '-',
                        'lokasiAset'       => $item->target_tipe === 'ruangan' ? '-' : ($item->aset->ruangan->nama_ruangan ?? '-'),
                        'tingkatKerusakan' => $item->tingkat_kerusakan ? ucfirst($item->tingkat_kerusakan) : null,
                        'tingkatRaw'       => $item->tingkat_kerusakan,
                        'deskripsi'        => $item->deskripsi_kerusakan ?? '-',
                        'tanggal'          => $item->tanggal_laporan,
                        'status'           => $item->status,
                        'ditanganiOleh'    => $item->penangan->name ?? null,
                        'catatanPenanganan'=> $item->catatan_penanganan ?? null,
                        'tanggalSelesai'   => $item->tanggal_selesai,
                        'fotoCount'        => $item->foto_kerusakan ? count(explode(',', $item->foto_kerusakan)) : 0,
                        'fotoUrls'         => $item->foto_kerusakan ? array_values(array_filter(array_map(function ($p) {
                            $p = str_replace('\\', '/', trim((string)$p));
                            if (!$p) return null;
                            if (str_starts_with($p, 'http://') || str_starts_with($p, 'https://')) return $p;
                            if (str_starts_with($p, '/storage/')) return $p;
                            if (str_starts_with($p, 'storage/')) return '/' . $p;
                            return '/storage/' . ltrim($p, '/');
                        }, explode(',', $item->foto_kerusakan)))) : [],
                        'fotoAset'         => $item->aset?->dokumentasi_url,
                    ];
                });

            return Inertia::render('LaporanKerusakan/Index', [
                'laporanProp' => $laporan,
                'activeTab'   => 'laporan'
            ]);
        }

        $pemeliharaan = Pemeliharaan::with(['aset.ruangan', 'ruangan', 'laporanKerusakan.pelapor'])
            ->orderBy('tanggal_mulai', 'desc')
            ->get()
            ->map(function ($item) {
                return [
                    'id'          => $item->id,
                    'targetTipe'  => $item->target_tipe,
                    'kodeAset'    => $item->target_tipe === 'ruangan' ? ($item->ruangan->kode_ruangan ?? '-') : ($item->aset->kode_aset ?? '-'),
                    'namaAset'    => $item->target_tipe === 'ruangan' ? ($item->ruangan->nama_ruangan ?? '-') : ($item->aset->nama_aset ?? '-'),
                    'kategori'    => $item->target_tipe === 'ruangan' ? 'Ruangan' : ($item->aset->kategori ?? '-'),
                    'jenis'       => ucfirst(str_replace('_', ' ', $item->jenis_pemeliharaan)),
                    'tanggal'     => $item->tanggal_mulai,
                    'teknisi'     => $item->petugas->name ?? 'Teknisi Internal',
                    'biaya'       => $item->biaya ?? 0,
                    'sumberDana'  => $item->sumber_dana ?? '-',
                    'hasil'       => $item->hasil_pemeliharaan ?? '-',
                    'status'      => ucfirst(str_replace('_', ' ', $item->status)),
                    'sumber'      => $item->laporan_kerusakan_id ? 'Dari Laporan' : 'Mandiri',
                ];
            });

        return Inertia::render('Pemeliharaan/Index', [
            'pemeliharaanProp' => $pemeliharaan,
            'activeTab'        => 'pemeliharaan'
        ]);
    }

    public function export(Request $request)
    {
        $type = $request->query('type', 'excel');
        
        if ($type === 'pdf') {
            $pemeliharaan = Pemeliharaan::with(['aset', 'ruangan'])->orderBy('tanggal_mulai', 'desc')->get();
            $pdf = Pdf::loadView('exports.pemeliharaan-pdf', compact('pemeliharaan'))->setPaper('a4', 'landscape');
            return $pdf->download('laporan-pemeliharaan.pdf');
        }
        
        return Excel::download(new PemeliharaanExport($request), 'laporan-pemeliharaan.xlsx');
    }

    public function create()
    {
        $asets = Aset::select('id', 'kode_aset', 'nama_aset', 'kondisi')->get()
            ->map(fn($a) => [
                'id'      => $a->id,
                'kode'    => $a->kode_aset,
                'nama'    => $a->nama_aset,
                'kondisi' => ucwords(str_replace('_', ' ', $a->kondisi)),
            ]);

        $ruangans = \App\Models\Ruangan::select('id', 'kode_ruangan', 'nama_ruangan', 'status')->get()
            ->map(fn($r) => [
                'id'      => $r->id,
                'kode'    => $r->kode_ruangan,
                'nama'    => $r->nama_ruangan,
                'kondisi' => ucwords($r->status),
            ]);

        return Inertia::render('Pemeliharaan/Create', [
            'asetsProp' => $asets,
            'ruangansProp' => $ruangans,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'target_tipe'          => 'required|in:aset,ruangan',
            'aset_id'              => 'required_if:target_tipe,aset|nullable|exists:aset,id',
            'ruangan_id'           => 'required_if:target_tipe,ruangan|nullable|exists:ruangan,id',
            'jenis_pemeliharaan'   => 'required|in:preventif,korektif',
            'deskripsi_pekerjaan'  => 'required|string',
            'biaya'                => 'nullable|numeric|min:0',
            'sumber_dana'          => 'nullable|in:BOS,APBN,APBD,Lainnya',
            'catatan_anggaran'     => 'nullable|string',
            'tanggal_mulai'        => 'required|date',
        ]);

        $targetTipe = $request->target_tipe;
        $asetId = $targetTipe === 'aset' ? $request->aset_id : null;
        $ruanganId = $targetTipe === 'ruangan' ? $request->ruangan_id : null;

        $lastPemeliharaan = Pemeliharaan::latest('id')->first();
        $nextId = $lastPemeliharaan ? $lastPemeliharaan->id + 1 : 1;
        $kodePemeliharaan = 'PML-' . str_pad($nextId, 3, '0', STR_PAD_LEFT);

        $pemeliharaan = Pemeliharaan::create([
            'kode_pemeliharaan'    => $kodePemeliharaan,
            'target_tipe'          => $targetTipe,
            'aset_id'              => $asetId,
            'ruangan_id'           => $ruanganId,
            'laporan_kerusakan_id' => null,
            'jenis_pemeliharaan'   => $request->jenis_pemeliharaan,
            'deskripsi_pekerjaan'  => $request->deskripsi_pekerjaan,
            'biaya'                => $request->biaya ?? 0,
            'sumber_dana'          => $request->sumber_dana,
            'catatan_anggaran'     => $request->catatan_anggaran,
            'tanggal_mulai'        => $request->tanggal_mulai,
            'status'               => 'dijadwalkan',
            'petugas_id'           => auth()->id(),
        ]);

        $wakaIds = User::where('role', 'waka')->pluck('id')->toArray();
        $targetName = $targetTipe === 'ruangan'
            ? (\App\Models\Ruangan::find($ruanganId)?->nama_ruangan ?? "ruangan")
            : (\App\Models\Aset::find($asetId)?->nama_aset ?? "aset");

        NotifikasiService::kirimMassal(
            $wakaIds,
            'Pemeliharaan Baru',
            "Terdapat jadwal pemeliharaan baru ({$kodePemeliharaan}) untuk {$targetName}.",
            '/pemeliharaan',
            'info'
        );

        return redirect()->route('pemeliharaan.index')->with('success', 'Catatan pemeliharaan mandiri berhasil dibuat.');
    }

    public function show($id)
    {
        $pemeliharaan = Pemeliharaan::with(['aset.ruangan', 'ruangan', 'petugas', 'laporanKerusakan.pelapor'])
            ->findOrFail($id);

        $targetName = $pemeliharaan->target_tipe === 'ruangan'
            ? ($pemeliharaan->ruangan->nama_ruangan ?? 'Ruangan')
            : ($pemeliharaan->aset->nama_aset ?? 'Aset');

        $kodeTarget = $pemeliharaan->target_tipe === 'ruangan'
            ? ($pemeliharaan->ruangan->kode_ruangan ?? '-')
            : ($pemeliharaan->aset->kode_aset ?? '-');

        $detail = [
            'id'                  => $pemeliharaan->id,
            'kode_pemeliharaan'   => $pemeliharaan->kode_pemeliharaan,
            'target_tipe'         => $pemeliharaan->target_tipe,
            'nama_target'         => $targetName,
            'kode_target'         => $kodeTarget,
            'lokasi'              => $pemeliharaan->target_tipe === 'ruangan' ? ($pemeliharaan->ruangan->lantai ?? '-') : ($pemeliharaan->aset->ruangan->nama_ruangan ?? '-'),
            'jenis_pemeliharaan'  => ucfirst(str_replace('_', ' ', $pemeliharaan->jenis_pemeliharaan)),
            'deskripsi_pekerjaan' => $pemeliharaan->deskripsi_pekerjaan,
            'biaya'               => $pemeliharaan->biaya ?? 0,
            'sumber_dana'         => $pemeliharaan->sumber_dana ?? '-',
            'catatan_anggaran'    => $pemeliharaan->catatan_anggaran ?? '-',
            'tanggal_mulai'       => $pemeliharaan->tanggal_mulai,
            'tanggal_selesai'     => $pemeliharaan->tanggal_selesai ?? '-',
            'status'              => $pemeliharaan->status,
            'hasil_pemeliharaan'  => $pemeliharaan->hasil_pemeliharaan ?? '-',
            'kondisi_setelah'     => $pemeliharaan->kondisi_setelah ?? '-',
            'petugas'             => $pemeliharaan->petugas->name ?? 'Teknisi Internal',
            'laporan_kerusakan'   => $pemeliharaan->laporanKerusakan ? [
                'kode'            => $pemeliharaan->laporanKerusakan->kode_laporan,
                'pelapor'         => $pemeliharaan->laporanKerusakan->pelapor->name ?? '-',
                'deskripsi'       => $pemeliharaan->laporanKerusakan->deskripsi_kerusakan,
                'foto_urls'       => $pemeliharaan->laporanKerusakan->foto_kerusakan ? array_values(array_filter(array_map(function ($p) {
                    $p = str_replace('\\', '/', trim((string)$p));
                    if (!$p) return null;
                    if (str_starts_with($p, 'http://') || str_starts_with($p, 'https://')) return $p;
                    if (str_starts_with($p, '/storage/')) return $p;
                    if (str_starts_with($p, 'storage/')) return '/' . $p;
                    return '/storage/' . ltrim($p, '/');
                }, explode(',', $pemeliharaan->laporanKerusakan->foto_kerusakan)))) : [],
            ] : null,
        ];

        return Inertia::render('Pemeliharaan/Detail', [
            'detail' => $detail
        ]);
    }

    public function edit($id)
    {
        $pemeliharaan = Pemeliharaan::findOrFail($id);

        $asets = Aset::select('id', 'kode_aset', 'nama_aset', 'kondisi')->get()
            ->map(fn($a) => [
                'id'      => $a->id,
                'kode'    => $a->kode_aset,
                'nama'    => $a->nama_aset,
                'kondisi' => ucwords(str_replace('_', ' ', $a->kondisi)),
            ]);

        $ruangans = \App\Models\Ruangan::select('id', 'kode_ruangan', 'nama_ruangan', 'status')->get()
            ->map(fn($r) => [
                'id'      => $r->id,
                'kode'    => $r->kode_ruangan,
                'nama'    => $r->nama_ruangan,
                'kondisi' => ucwords($r->status),
            ]);

        return Inertia::render('Pemeliharaan/Edit', [
            'pemeliharaan' => $pemeliharaan,
            'asetsProp'    => $asets,
            'ruangansProp' => $ruangans,
        ]);
    }

    public function update(Request $request, $id)
    {
        $pemeliharaan = Pemeliharaan::findOrFail($id);

        $request->validate([
            'target_tipe'          => 'required|in:aset,ruangan',
            'aset_id'              => 'required_if:target_tipe,aset|nullable|exists:aset,id',
            'ruangan_id'           => 'required_if:target_tipe,ruangan|nullable|exists:ruangan,id',
            'jenis_pemeliharaan'   => 'required|in:preventif,korektif',
            'deskripsi_pekerjaan'  => 'required|string',
            'biaya'                => 'nullable|numeric|min:0',
            'sumber_dana'          => 'nullable|in:BOS,APBN,APBD,Lainnya',
            'catatan_anggaran'     => 'nullable|string',
            'tanggal_mulai'        => 'required|date',
            'status'               => 'required|in:dijadwalkan,berlangsung,selesai,dibatalkan',
            'hasil_pemeliharaan'   => 'nullable|string',
            'kondisi_setelah'      => 'nullable|in:baik,rusak_ringan,rusak_berat',
        ]);

        $updateData = [
            'target_tipe'         => $request->target_tipe,
            'aset_id'             => $request->target_tipe === 'aset' ? $request->aset_id : null,
            'ruangan_id'          => $request->target_tipe === 'ruangan' ? $request->ruangan_id : null,
            'jenis_pemeliharaan'  => $request->jenis_pemeliharaan,
            'deskripsi_pekerjaan' => $request->deskripsi_pekerjaan,
            'biaya'               => $request->biaya ?? 0,
            'sumber_dana'         => $request->sumber_dana,
            'catatan_anggaran'    => $request->catatan_anggaran,
            'tanggal_mulai'       => $request->tanggal_mulai,
            'status'              => $request->status,
            'hasil_pemeliharaan'  => $request->hasil_pemeliharaan,
            'kondisi_setelah'     => $request->kondisi_setelah,
        ];

        if ($request->status === 'selesai' && !$pemeliharaan->tanggal_selesai) {
            $updateData['tanggal_selesai'] = now()->toDateString();
        }

        $pemeliharaan->update($updateData);

        // Jika selesai dan menargetkan aset, pulihkan status aset
        if ($pemeliharaan->target_tipe === 'aset' && $pemeliharaan->aset_id) {
            $aset = Aset::find($pemeliharaan->aset_id);
            if ($aset) {
                if ($request->status === 'selesai') {
                    $aset->update([
                        'status'  => 'tersedia',
                        'kondisi' => $request->kondisi_setelah ?: 'baik',
                    ]);
                } elseif ($request->status === 'berlangsung') {
                    $aset->update([
                        'status' => 'dalam_pemeliharaan',
                    ]);
                }
            }
        }

        return redirect()->route('pemeliharaan.index')->with('success', 'Data pemeliharaan berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $pemeliharaan = Pemeliharaan::findOrFail($id);
        $pemeliharaan->delete();

        return redirect()->route('pemeliharaan.index')->with('success', 'Catatan pemeliharaan berhasil dihapus.');
    }
}
