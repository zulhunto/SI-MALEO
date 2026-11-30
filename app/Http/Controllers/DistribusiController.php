<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\Ruangan;
use App\Models\DistribusiAset;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Str;
use Barryvdh\DomPDF\Facade\Pdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use App\Services\QrCodeService;

class DistribusiController extends Controller
{
    public function index()
    {
        $distribusi = DistribusiAset::with(['aset', 'keRuangan', 'dicatatOleh'])
            ->orderBy('tanggal_distribusi', 'desc')
            ->orderBy('id', 'desc')
            ->get()
            ->groupBy('kode_distribusi')
            ->map(function ($group) {
                $first = $group->first();
                $itemsDetail = $group->map(function ($it) {
                    return [
                        'id'         => $it->id,
                        'nama_aset'  => $it->aset->nama_aset ?? '(Aset Dihapus)',
                        'kode_aset'  => $it->aset->kode_aset ?? '-',
                        'jumlah'     => $it->jumlah,
                    ];
                })->values();

                $names = $group->map(function ($it) {
                    return $it->aset->nama_aset ?? '(Aset Dihapus)';
                })->filter()->unique()->values();

                $codes = $group->map(function ($it) {
                    return $it->aset->kode_aset ?? '-';
                })->filter()->unique()->values();

                $totalUnit = (int) $group->sum('jumlah');

                return [
                    'id'                 => $first->id,
                    'kode_distribusi'    => $first->kode_distribusi,
                    'aset_nama'          => $names->implode(', ') ?: '-',
                    'aset_kode'          => $codes->implode(', ') ?: ($first->aset->kode_aset ?? '-'),
                    'ke_ruangan'         => $first->keRuangan->nama_ruangan ?? '-',
                    'jumlah'             => $totalUnit,
                    'total_item_count'   => $group->count(),
                    'items_detail'       => $itemsDetail,
                    'tanggal_distribusi' => $first->tanggal_distribusi ? \Carbon\Carbon::parse($first->tanggal_distribusi)->format('Y-m-d') : '-',
                    'nama_pihak_kedua'   => $first->nama_pihak_kedua ?: '-',
                    'jabatan_pihak_kedua'=> $first->jabatan_pihak_kedua ?: '-',
                    'ttd_pihak_kedua'    => $first->ttd_pihak_kedua,
                    'has_ttd'            => !empty($first->ttd_pihak_kedua),
                    'keterangan'         => $first->keterangan,
                    'dicatat_oleh'       => $first->dicatatOleh->name ?? '-',
                ];
            })
            ->values();

        return Inertia::render('Distribusi/Index', [
            'distribusiProp' => $distribusi
        ]);
    }

    public function create()
    {
        // Aset yang belum memiliki ruangan (ruangan_id null)
        $asets = Aset::whereNull('ruangan_id')
            ->where(function ($q) {
                $q->whereNull('status')
                  ->orWhereNotIn('status', ['dihapus', 'dihapuskan']);
            })
            ->orderBy('nama_aset')
            ->get()
            ->map(function ($a) {
                return [
                    'id' => $a->id,
                    'nama_aset' => $a->nama_aset,
                    'kode_aset' => $a->kode_aset ?? '-',
                    'jumlah' => (int)($a->jumlah ?? 1),
                    'kondisi' => $a->kondisi_barang ?? ucwords(str_replace('_', ' ', $a->kondisi ?? 'Baik')),
                ];
            });

        $ruangans = Ruangan::orderBy('nama_ruangan')->get()->map(function ($r) {
            return [
                'id' => $r->id,
                'nama_ruangan' => $r->nama_ruangan,
                'kode_ruangan' => $r->kode_ruangan ?? '-',
            ];
        });

        $gurus = \App\Models\Guru::orderBy('nama', 'asc')->get(['id', 'nama', 'nip']);

        return Inertia::render('Distribusi/Create', [
            'asetsProp'    => $asets,
            'ruangansProp' => $ruangans,
            'gurusProp'    => $gurus,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'items'               => 'required|array|min:1',
            'items.*.aset_id'     => 'required|exists:aset,id|distinct',
            'items.*.jumlah'      => 'required|integer|min:1',
            'ke_ruangan_id'       => 'required|exists:ruangan,id',
            'tanggal_distribusi'  => 'required|date',
            'keterangan'          => 'nullable|string',
            'nama_pihak_kedua'    => 'required|string|max:255',
            'jabatan_pihak_kedua' => 'required|string|max:255',
            'ttd_pihak_kedua'     => 'nullable|string',
        ], [
            'items.*.aset_id.distinct' => 'Terdapat aset duplikat yang dipilih lebih dari sekali pada daftar item.',
        ]);

        return \DB::transaction(function () use ($validated, $request) {
            $kodeDistribusi = 'DST-' . strtoupper(Str::random(6));

            foreach ($validated['items'] as $item) {
                $aset = Aset::findOrFail($item['aset_id']);
                
                // Cek jumlah
                if ($item['jumlah'] > $aset->jumlah) {
                    return back()->withErrors(['items' => "Jumlah distribusi untuk {$aset->nama_aset} tidak boleh melebihi stok yang tersedia ({$aset->jumlah} unit)."]);
                }
                
                // Catat di distribusi_aset
                $distribusi = DistribusiAset::create([
                    'kode_distribusi'     => $kodeDistribusi,
                    'aset_id'             => $aset->id,
                    'ke_ruangan_id'       => $validated['ke_ruangan_id'],
                    'jumlah'              => $item['jumlah'],
                    'tanggal_distribusi'  => $validated['tanggal_distribusi'],
                    'keterangan'          => $validated['keterangan'],
                    'dicatat_oleh'        => auth()->id(),
                    'nama_pihak_kedua'    => $validated['nama_pihak_kedua'],
                    'jabatan_pihak_kedua' => $validated['jabatan_pihak_kedua'],
                    'ttd_pihak_kedua'     => $validated['ttd_pihak_kedua'] ?? ($request->ttd_pihak_kedua ?: null),
                ]);

                // Update ruangan pada aset
                // Jika distribusinya kurang dari total jumlah aset, aset dipecah secara sistematis.
                if ($item['jumlah'] < $aset->jumlah) {
                    $sisa = $aset->jumlah - $item['jumlah'];
                    $hargaSatuan = $aset->harga_satuan_perolehan ?? ($aset->nilai_perolehan / $aset->jumlah);

                    // Parse nomor register lama jika berupa range (misal '0001 s/d 0100')
                    $startNum = 1;
                    $endNum = $aset->jumlah;
                    if ($aset->nomor_register && preg_match('/(\d+)\s*(?:s\/d|-)\s*(\d+)/', $aset->nomor_register, $m)) {
                        $startNum = (int)$m[1];
                        $endNum = (int)$m[2];
                    } else if ($aset->nomor_register && is_numeric(trim($aset->nomor_register))) {
                        $startNum = (int)trim($aset->nomor_register);
                        $endNum = $startNum + $aset->jumlah - 1;
                    }

                    // Nomor register & kode untuk unit yang didistribusikan (aset baru ke ruangan)
                    $splitEndNum = $startNum + $item['jumlah'] - 1;
                    $regDistribusi = ($item['jumlah'] > 1)
                        ? str_pad($startNum, 4, '0', STR_PAD_LEFT) . ' s/d ' . str_pad($splitEndNum, 4, '0', STR_PAD_LEFT)
                        : str_pad($startNum, 4, '0', STR_PAD_LEFT);

                    $kodeDistribusi = ($item['jumlah'] > 1)
                        ? $aset->kode_barang . '.' . str_pad($startNum, 4, '0', STR_PAD_LEFT) . '-' . str_pad($splitEndNum, 4, '0', STR_PAD_LEFT)
                        : $aset->kode_barang . '.' . str_pad($startNum, 4, '0', STR_PAD_LEFT);

                    // Sisa register & kode untuk aset induk yang masih di gudang
                    $sisaStartNum = $splitEndNum + 1;
                    $regSisa = ($sisa > 1)
                        ? str_pad($sisaStartNum, 4, '0', STR_PAD_LEFT) . ' s/d ' . str_pad($endNum, 4, '0', STR_PAD_LEFT)
                        : str_pad($sisaStartNum, 4, '0', STR_PAD_LEFT);

                    $kodeSisa = ($sisa > 1)
                        ? $aset->kode_barang . '.' . str_pad($sisaStartNum, 4, '0', STR_PAD_LEFT) . '-' . str_pad($endNum, 4, '0', STR_PAD_LEFT)
                        : $aset->kode_barang . '.' . str_pad($sisaStartNum, 4, '0', STR_PAD_LEFT);

                    // Update sisa aset yang masih di gudang (belum ditempatkan)
                    $aset->update([
                        'jumlah'          => $sisa,
                        'nilai_perolehan' => $hargaSatuan * $sisa,
                        'nomor_register'  => $regSisa,
                        'kode_aset'       => $kodeSisa,
                        'qr_code'         => 'QR-' . $kodeSisa,
                    ]);

                    // Buat aset baru untuk ruangan tujuan
                    $asetBaru = $aset->replicate();
                    $asetBaru->jumlah = $item['jumlah'];
                    $asetBaru->nilai_perolehan = $hargaSatuan * $item['jumlah'];
                    $asetBaru->ruangan_id = $validated['ke_ruangan_id'];
                    $asetBaru->nomor_register = $regDistribusi;
                    $asetBaru->kode_aset = $kodeDistribusi;
                    $asetBaru->qr_code = 'QR-' . $kodeDistribusi;
                    $asetBaru->save();

                    // Update relasi distribusi ke aset baru
                    $distribusi->update(['aset_id' => $asetBaru->id]);
                } else {
                    $aset->update([
                        'ruangan_id' => $validated['ke_ruangan_id']
                    ]);
                }
            }

            $totalItem = count($validated['items']);
            return redirect()->route('distribusi.index')->with('success', "Distribusi aset berhasil dicatat ({$totalItem} macam item).");
        });
    }

    /**
     * Tampilkan halaman Detail Riwayat Distribusi Aset.
     */
    public function show($id)
    {
        $base = DistribusiAset::with(['aset', 'keRuangan', 'dicatatOleh'])->findOrFail($id);

        $items = DistribusiAset::with(['aset', 'keRuangan', 'dicatatOleh'])
            ->where('kode_distribusi', $base->kode_distribusi)
            ->get();

        $distribusi = [
            'id'                  => $base->id,
            'kode_distribusi'     => $base->kode_distribusi,
            'tanggal_distribusi'  => $base->tanggal_distribusi ? \Carbon\Carbon::parse($base->tanggal_distribusi)->format('d/m/Y') : '-',
            'tanggal_formatted'   => $base->tanggal_distribusi ? \Carbon\Carbon::parse($base->tanggal_distribusi)->translatedFormat('l, d F Y') : '-',
            'keterangan'          => $base->keterangan,
            'nama_pihak_kedua'    => $base->nama_pihak_kedua ?: '-',
            'jabatan_pihak_kedua' => $base->jabatan_pihak_kedua ?: '-',
            'ttd_pihak_kedua'     => $base->ttd_pihak_kedua,
            'ruangan_tujuan'      => [
                'id'           => $base->keRuangan->id ?? null,
                'nama_ruangan' => $base->keRuangan->nama_ruangan ?? '-',
                'kode_ruangan' => $base->keRuangan->kode_ruangan ?? '-',
            ],
            'dicatat_oleh'        => $base->dicatatOleh ? [
                'id'   => $base->dicatatOleh->id,
                'name' => $base->dicatatOleh->name,
                'role' => $base->dicatatOleh->role,
            ] : null,
            'created_at'          => $base->created_at ? $base->created_at->translatedFormat('d F Y H:i') : '-',
            'total_unit'          => (int) $items->sum('jumlah'),
            'total_macam'         => $items->count(),
            'items'               => $items->map(function ($it, $idx) {
                return [
                    'no'             => $idx + 1,
                    'id'             => $it->id,
                    'aset_id'        => $it->aset_id,
                    'nama_aset'      => $it->aset->nama_aset ?? '(Aset Dihapus)',
                    'kode_aset'      => $it->aset->kode_aset ?? '-',
                    'merek_tipe'     => $it->aset->merek_tipe ?? '-',
                    'kondisi_barang' => $it->aset->kondisi_barang ?? ucwords(str_replace('_', ' ', $it->aset->kondisi ?? 'Baik')),
                    'jumlah'         => $it->jumlah,
                    'foto'           => $it->aset && $it->aset->foto ? asset('storage/' . $it->aset->foto) : null,
                ];
            })->values(),
        ];

        return Inertia::render('Distribusi/Detail', [
            'distribusi' => $distribusi
        ]);
    }

    /**
     * Simpan / Perbarui Tanda Tangan Penerima (Pihak Kedua) Distribusi Aset.
     */
    public function simpanTtd(Request $request, $id)
    {
        $request->validate([
            'ttd_pihak_kedua' => 'nullable|string',
        ]);

        $base = DistribusiAset::findOrFail($id);

        DistribusiAset::where('kode_distribusi', $base->kode_distribusi)
            ->update([
                'ttd_pihak_kedua' => $request->ttd_pihak_kedua,
            ]);

        return back()->with('success', 'Tanda tangan digital penerima berhasil disimpan.');
    }

    /**
     * Unduh berkas PDF Berita Acara Serah Terima (BAST) untuk satu transaksi distribusi.
     */
    public function exportPdf($id)
    {
        $baseDistribusi = DistribusiAset::findOrFail($id);

        $distribusiList = DistribusiAset::with(['aset', 'keRuangan', 'dicatatOleh'])
            ->where('kode_distribusi', $baseDistribusi->kode_distribusi)
            ->get();

        $verificationUrl = url("/verifikasi-distribusi/{$baseDistribusi->kode_distribusi}");

        $qrCodeSvg = null;
        if (!empty($baseDistribusi->ttd_pihak_kedua)) {
            try {
                $qrCodeSvg = QrCodeService::generateWithLogo($verificationUrl, 120, 'smk');
            } catch (\Throwable $e) {
                $qrCodeSvg = null;
            }
        }

        $pdf = Pdf::loadView('exports.distribusi-pdf', compact('distribusiList', 'baseDistribusi', 'verificationUrl', 'qrCodeSvg'))->setPaper('a4', 'portrait');
        $filename = 'BAST-Distribusi-' . $baseDistribusi->kode_distribusi . '.pdf';
        
        return $pdf->download($filename);
    }

    /**
     * Tampilkan Print Preview langsung di peramban untuk BAST Distribusi Aset.
     */
    public function printBast($id)
    {
        $baseDistribusi = DistribusiAset::findOrFail($id);

        $distribusiList = DistribusiAset::with(['aset', 'keRuangan', 'dicatatOleh'])
            ->where('kode_distribusi', $baseDistribusi->kode_distribusi)
            ->get();

        $verificationUrl = url("/verifikasi-distribusi/{$baseDistribusi->kode_distribusi}");

        $qrCodeSvg = null;
        if (!empty($baseDistribusi->ttd_pihak_kedua)) {
            try {
                $qrCodeSvg = QrCodeService::generateWithLogo($verificationUrl, 120, 'smk');
            } catch (\Throwable $e) {
                $qrCodeSvg = null;
            }
        }

        return view('exports.distribusi-print', compact('distribusiList', 'baseDistribusi', 'verificationUrl', 'qrCodeSvg'));
    }

    /**
     * Halaman Verifikasi Tanda Tangan Digital Distribusi Aset (Akses Publik via Scan QR).
     */
    public function verifikasiTtd($kode)
    {
        $baseDistribusi = DistribusiAset::with(['aset', 'keRuangan', 'dicatatOleh'])
            ->where('kode_distribusi', $kode)
            ->first();

        if (!$baseDistribusi && is_numeric($kode)) {
            $baseDistribusi = DistribusiAset::with(['aset', 'keRuangan', 'dicatatOleh'])->find((int)$kode);
        }

        if (!$baseDistribusi) {
            abort(404, 'Data Berita Acara atau tanda tangan digital distribusi aset tidak ditemukan.');
        }

        $distribusiList = DistribusiAset::with(['aset', 'keRuangan', 'dicatatOleh'])
            ->where('kode_distribusi', $baseDistribusi->kode_distribusi)
            ->get();

        $appSetting = \App\Models\Pengaturan::first();

        return view('verifikasi.distribusi-ttd-digital', compact('baseDistribusi', 'distribusiList', 'appSetting'));
    }

    /**
     * Unduh Laporan Rekapitulasi Riwayat Distribusi Aset (Tabel Keseluruhan / Filter).
     */
    public function exportRekapPdf(Request $request)
    {
        $query = DistribusiAset::with(['aset', 'keRuangan', 'dicatatOleh'])
            ->orderBy('tanggal_distribusi', 'desc');

        if ($request->filled('ruangan')) {
            $query->whereHas('keRuangan', function($q) use ($request) {
                $q->where('nama_ruangan', $request->query('ruangan'));
            });
        }

        if ($request->filled('tahun')) {
            $query->whereYear('tanggal_distribusi', $request->query('tahun'));
        }

        if ($request->filled('search')) {
            $s = $request->query('search');
            $query->where(function($q) use ($s) {
                $q->where('kode_distribusi', 'like', "%{$s}%")
                  ->orWhereHas('aset', fn($sub) => $sub->where('nama_aset', 'like', "%{$s}%"))
                  ->orWhereHas('keRuangan', fn($sub) => $sub->where('nama_ruangan', 'like', "%{$s}%"));
            });
        }

        $distribusiList = $query->get();

        $pdf = Pdf::loadView('exports.distribusi-rekap-pdf', compact('distribusiList'))
            ->setPaper('a4', 'landscape');

        $filename = 'Laporan-Distribusi-Aset-' . date('Ymd_His') . '.pdf';
        return $pdf->download($filename);
    }
}
