<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\DistribusiAset;
use App\Models\LaporanKerusakan;
use App\Models\MutasiAset;
use App\Models\Pemeliharaan;
use App\Models\Peminjaman;
use App\Models\PenerimaanBhp;
use App\Models\PengeluaranBhp;
use App\Models\PenghapusanAset;
use App\Models\Ruangan;
use App\Services\QrCodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LaporanController extends Controller
{
    public function index()
    {
        $totalAset = Aset::count();
        $totalNilai = (float) Aset::sum('nilai_perolehan');
        $totalRuangan = Ruangan::count();
        $totalDistribusi = DistribusiAset::distinct('kode_distribusi')->count('kode_distribusi');
        $totalMutasi = MutasiAset::distinct('kode_mutasi')->count('kode_mutasi');
        $totalPeminjaman = Peminjaman::count();
        $totalBhpKeluar = PengeluaranBhp::distinct('kode_pengeluaran')->count('kode_pengeluaran');
        $totalPemeliharaan = Pemeliharaan::count();

        return Inertia::render('Laporan/Index', [
            'stats' => [
                'totalAset'        => $totalAset,
                'totalNilai'       => $totalNilai,
                'totalRuangan'     => $totalRuangan,
                'totalBeritaAcara' => $totalDistribusi + $totalMutasi + $totalPeminjaman + $totalBhpKeluar,
                'totalBhpKeluar'   => $totalBhpKeluar,
                'totalPemeliharaan'=> $totalPemeliharaan,
            ]
        ]);
    }

    public function kib()
    {
        $assets = Aset::with(['ruangan', 'programKeahlian'])
            ->where('jenis_aset', 'Modal')
            ->orWhereNull('jenis_aset')
            ->orderBy('id')
            ->get()
            ->map(function ($a, $index) {
                $tahunBeli = $a->tahun_pengadaan;
                if (!$tahunBeli && $a->tanggal_perolehan) {
                    $tahunBeli = date('Y', strtotime($a->tanggal_perolehan));
                }

                $hargaSatuan = (float)($a->harga_satuan_perolehan ?: ($a->harga_perolehan ?: 0));
                $jumlah = (int)($a->jumlah ?: 1);
                $totalNilai = (float)($a->nilai_perolehan ?: ($hargaSatuan * $jumlah));

                return [
                    'id'             => $a->id,
                    'noUrut'         => $index + 1,
                    'kodeAset'       => $a->kode_aset ?? '-',
                    'kodeBarang'     => $a->kode_barang ?? ($a->kode_aset ?? '-'),
                    'register'       => $a->nomor_register ?: str_pad($index + 1, 4, '0', STR_PAD_LEFT),
                    'namaBarang'     => $a->nama_aset,
                    'merk'           => $a->merek_tipe ?? $a->merk ?? '-',
                    'spesifikasi'    => $a->spesifikasi ?? '-',
                    'kategori'       => $a->kategori ?? 'Lainnya',
                    'tahunBeli'      => $tahunBeli ?: '-',
                    'asalUsul'       => $a->cara_perolehan ?? $a->sumber_dana ?? 'Pembelian',
                    'jumlah'         => $jumlah,
                    'satuan'         => $a->satuan ?? 'Unit',
                    'hargaSatuan'    => $hargaSatuan,
                    'totalNilai'     => $totalNilai,
                    'kondisi'        => $a->kondisi_barang ?? ucwords(str_replace('_', ' ', $a->kondisi ?? 'Baik')),
                    'ruangan'        => $a->ruangan->nama_ruangan ?? '-',
                    'penanggungJawab'=> $a->penanggung_jawab ?? '-',
                    'nomorBa'        => $a->ba ?? '-',
                    'catatan'        => $a->catatan_lapangan ?? '-',
                    'keterangan'     => $a->keterangan ?? '-',
                ];
            });

        // Ambil filter yang benar-benar ada di database
        $kategoris = Aset::whereNotNull('kategori')->where('kategori', '!=', '')->distinct()->pluck('kategori')->values();
        $ruangans = Ruangan::select('id', 'nama_ruangan')->orderBy('nama_ruangan')->get();
        $tahuns = Aset::whereNotNull('tahun_pengadaan')->where('tahun_pengadaan', '!=', '')->distinct()->pluck('tahun_pengadaan')->sortDesc()->values();

        return Inertia::render('Laporan/Kib', [
            'kibDataProp' => $assets,
            'kategoris'   => $kategoris,
            'ruangans'    => $ruangans,
            'tahuns'      => $tahuns,
            'ttdWakaUri'  => QrCodeService::generateWakaQrDataUri('kib'),
        ]);
    }

    public function kir()
    {
        $ruangans = Ruangan::with(['asets' => function ($q) {
            $q->orderBy('nama_aset');
        }, 'guru', 'programKeahlian'])
        ->orderBy('nama_ruangan')
        ->get()
        ->map(function ($r) {
            return [
                'id'                   => $r->id,
                'kode'                 => $r->kode_ruangan ?? ('RNG-' . str_pad($r->id, 3, '0', STR_PAD_LEFT)),
                'nama'                 => $r->nama_ruangan,
                'lantai'               => $r->lantai ?? 'Lantai 1',
                'kapasitas'            => $r->kapasitas ? ($r->kapasitas . ' Orang') : '-',
                'programKeahlian'      => $r->programKeahlian->nama_program ?? '-',
                'penanggungJawab'      => $r->guru->nama ?? 'Pengurus Barang / Sarpras',
                'items'                => $r->asets->values()->map(function ($a, $idx) {
                    $tahun = $a->tahun_pengadaan ?: ($a->tanggal_perolehan ? date('Y', strtotime($a->tanggal_perolehan)) : '-');
                    $harga = (float)($a->harga_satuan_perolehan ?: ($a->harga_perolehan ?: 0));
                    $jumlah = (int)($a->jumlah ?: 1);
                    $totalNilai = (float)($a->nilai_perolehan ?: ($harga * $jumlah));

                    return [
                        'id'             => $a->id,
                        'nomorUrut'      => $idx + 1,
                        'kodeAset'       => $a->kode_aset ?? '-',
                        'kodeBarang'     => $a->kode_barang ?? ($a->kode_aset ?? '-'),
                        'nomorRegister'  => $a->nomor_register ?? '-',
                        'namaBarang'     => $a->nama_aset,
                        'merk'           => $a->merek_tipe ?? $a->merk ?? '-',
                        'spesifikasi'    => $a->spesifikasi ?? '-',
                        'kategori'       => $a->kategori ?? '-',
                        'tahun'          => $tahun,
                        'kondisi'        => $a->kondisi_barang ?? ucwords(str_replace('_', ' ', $a->kondisi ?? 'Baik')),
                        'jumlah'         => $jumlah,
                        'satuan'         => $a->satuan ?? 'Unit',
                        'harga'          => $harga,
                        'totalNilai'     => $totalNilai,
                        'penanggungJawab'=> $a->penanggung_jawab ?? '-',
                        'keterangan'     => $a->keterangan ?? '-',
                    ];
                })
            ];
        });

        return Inertia::render('Laporan/Kir', [
            'ruangansProp' => $ruangans,
            'ttdWakaUri'   => QrCodeService::generateWakaQrDataUri('kir'),
        ]);
    }

    public function rekapitulasi()
    {
        $assets = Aset::with('ruangan')->get();

        // 1. Rekapitulasi Berdasarkan Kategori Nyata di Database
        $kategoriList = Aset::whereNotNull('kategori')
            ->where('kategori', '!=', '')
            ->distinct()
            ->pluck('kategori')
            ->values();

        if ($kategoriList->isEmpty()) {
            $kategoriList = collect(['Elektronik', 'Furnitur', 'Alat Tulis Kantor', 'Lainnya']);
        }

        $rekapKategori = [];
        $idKat = 1;

        foreach ($kategoriList as $kat) {
            $subset = $assets->where('kategori', $kat);
            if ($subset->count() > 0) {
                $rekapKategori[] = [
                    'id'                 => $idKat++,
                    'golongan'           => $kat,
                    'kondisiBaik'        => $subset->filter(fn($a) => in_array($a->kondisi_barang, ['Baik']) || $a->kondisi === 'baik')->sum(fn($a) => (int)($a->jumlah ?: 1)),
                    'kondisiRusakRingan' => $subset->filter(fn($a) => in_array($a->kondisi_barang, ['Rusak Ringan']) || $a->kondisi === 'rusak_ringan')->sum(fn($a) => (int)($a->jumlah ?: 1)),
                    'kondisiRusakBerat'  => $subset->filter(fn($a) => in_array($a->kondisi_barang, ['Rusak Berat']) || $a->kondisi === 'rusak_berat')->sum(fn($a) => (int)($a->jumlah ?: 1)),
                    'totalItem'          => (int)$subset->sum(fn($a) => (int)($a->jumlah ?: 1)),
                    'totalNilai'         => (float)$subset->sum(fn($a) => (float)($a->nilai_perolehan ?: (($a->harga_satuan_perolehan ?: 0) * ($a->jumlah ?: 1)))),
                ];
            }
        }

        // 2. Rekapitulasi Berdasarkan Lokasi Ruangan Nyata di Database
        $ruangans = Ruangan::with('asets')->orderBy('nama_ruangan')->get();
        $rekapRuangan = $ruangans->map(function ($r, $idx) {
            $items = $r->asets;
            return [
                'id'                 => $idx + 1,
                'ruangan'            => $r->nama_ruangan,
                'kodeRuangan'        => $r->kode_ruangan ?? ('RNG-' . $r->id),
                'kondisiBaik'        => $items->filter(fn($a) => in_array($a->kondisi_barang, ['Baik']) || $a->kondisi === 'baik')->sum(fn($a) => (int)($a->jumlah ?: 1)),
                'kondisiRusakRingan' => $items->filter(fn($a) => in_array($a->kondisi_barang, ['Rusak Ringan']) || $a->kondisi === 'rusak_ringan')->sum(fn($a) => (int)($a->jumlah ?: 1)),
                'kondisiRusakBerat'  => $items->filter(fn($a) => in_array($a->kondisi_barang, ['Rusak Berat']) || $a->kondisi === 'rusak_berat')->sum(fn($a) => (int)($a->jumlah ?: 1)),
                'totalItem'          => (int)$items->sum(fn($a) => (int)($a->jumlah ?: 1)),
                'totalNilai'         => (float)$items->sum(fn($a) => (float)($a->nilai_perolehan ?: (($a->harga_satuan_perolehan ?: 0) * ($a->jumlah ?: 1)))),
            ];
        });

        return Inertia::render('Laporan/Rekapitulasi', [
            'rekapProp'        => $rekapKategori,
            'rekapRuanganProp' => $rekapRuangan,
            'ttdWakaUri'       => QrCodeService::generateWakaQrDataUri('rekapitulasi'),
        ]);
    }

    public function beritaAcara(Request $request)
    {
        $allDocuments = $this->getBeritaAcaraDocuments();

        return Inertia::render('Laporan/BeritaAcara', [
            'documentsProp' => $allDocuments,
            'ttdWakaUri'    => QrCodeService::generateWakaQrDataUri('berita-acara'),
        ]);
    }

    public function beritaAcaraPrint(Request $request)
    {
        $docId = $request->query('doc_id');
        $documents = $this->getBeritaAcaraDocuments();
        $doc = $documents->firstWhere('id', $docId) ?? $documents->first();

        if (!$doc) {
            return redirect()->route('laporan.berita-acara')->with('error', 'Dokumen Berita Acara tidak ditemukan.');
        }

        return view('exports.berita-acara-print', compact('doc'));
    }

    public function beritaAcaraPdf(Request $request)
    {
        $docId = $request->query('doc_id');
        $documents = $this->getBeritaAcaraDocuments();
        $doc = $documents->firstWhere('id', $docId) ?? $documents->first();

        if (!$doc) {
            return redirect()->route('laporan.berita-acara')->with('error', 'Dokumen Berita Acara tidak ditemukan.');
        }

        $pdf = Pdf::loadView('exports.berita-acara-pdf', compact('doc'))
            ->setPaper('a4', 'portrait');

        $cleanNomor = preg_replace('/[^A-Za-z0-9_\-]/', '_', $doc['nomor'] ?? 'BAST');
        $filename = 'Berita-Acara-' . $cleanNomor . '.pdf';
        
        return $pdf->download($filename);
    }

    /**
     * Tampilkan Laporan Buku Catatan Pengeluaran Barang Habis Pakai (BHP).
     */
    public function pengeluaranBhp(Request $request, $module = null)
    {
        $bulan = $request->query('bulan', '');
        $tahun = $request->query('tahun', date('Y'));
        $asetId = $request->query('aset_id', '');

        $isOperator = ($module === 'operator') 
            || $request->query('from') === 'operator' 
            || $request->routeIs('operator.*') 
            || str_starts_with(trim($request->path(), '/'), 'operator');

        $activeModule = $isOperator ? 'operator' : 'laporan';
        $backUrl = $isOperator ? '/operator/pengeluaran-bhp' : '/laporan';
        $backLabel = $isOperator ? 'Catatan Pengeluaran BHP' : 'Pusat Laporan';

        $query = PengeluaranBhp::with(['aset', 'pencatat'])
            ->orderBy('tanggal_keluar', 'desc')
            ->orderBy('no_urut', 'desc');

        if ($tahun) {
            $query->whereYear('tanggal_keluar', $tahun);
        }

        if ($bulan) {
            $query->whereMonth('tanggal_keluar', $bulan);
        }

        if ($asetId) {
            $query->where('aset_id', $asetId);
        }

        $pengeluaran = $query->get()->map(function ($item, $index) {
            $tgl = $item->tanggal_keluar instanceof Carbon
                ? $item->tanggal_keluar->format('Y-m-d')
                : substr((string)$item->tanggal_keluar, 0, 10);

            return [
                'id'             => $item->id,
                'no_urut'        => $item->no_urut ?: ($index + 1),
                'tanggal_keluar' => $tgl,
                'aset_id'        => $item->aset_id,
                'nama_barang'    => $item->aset->nama_aset ?? '-',
                'kode_barang'    => $item->aset->kode_barang ?? $item->aset->kode_aset ?? '-',
                'jumlah'         => (int)$item->jumlah,
                'satuan'         => $item->satuan ?? $item->aset->satuan ?? 'Pcs',
                'penerima'       => $item->penerima,
                'ttd_penerima'   => $item->ttd_penerima,
                'keterangan'     => $item->keterangan ?? '-',
                'dicatat_oleh'   => $item->pencatat->name ?? '-',
                'stok_sisa'      => $item->aset->jumlah ?? 0,
            ];
        });

        // Daftar barang habis pakai untuk filter dropdown
        $barangList = Aset::where('jenis_aset', 'Barang Habis Pakai')
            ->orderBy('nama_aset')
            ->get(['id', 'nama_aset', 'kode_barang', 'kode_aset', 'satuan'])
            ->map(fn($a) => [
                'id'          => $a->id,
                'nama_barang' => $a->nama_aset,
                'kode_barang' => $a->kode_barang ?? $a->kode_aset ?? '-',
                'satuan'      => $a->satuan ?? 'Pcs',
            ]);

        // Daftar tahun yang ada pada riwayat pengeluaran
        $tahunsDb = PengeluaranBhp::selectRaw('YEAR(tanggal_keluar) as thn')
            ->distinct()
            ->pluck('thn')
            ->filter()
            ->map(fn($t) => (string)$t)
            ->toArray();
        $allTahuns = array_unique(array_merge([date('Y')], $tahunsDb));
        rsort($allTahuns);

        $totalPengeluaran = $pengeluaran->count();
        $totalBarangKeluar = $pengeluaran->sum('jumlah');
        $bulanIni = $pengeluaran->filter(fn($item) => substr($item['tanggal_keluar'], 0, 7) === date('Y-m'))->count();

        return Inertia::render('Laporan/PengeluaranBhp', [
            'pengeluaranProp'   => $pengeluaran,
            'barangList'        => $barangList,
            'tahuns'            => array_values($allTahuns),
            'filterTahun'       => (string)$tahun,
            'filterBulan'       => (string)$bulan,
            'filterBarang'      => (string)$asetId,
            'totalPengeluaran'  => $totalPengeluaran,
            'totalBarangKeluar' => $totalBarangKeluar,
            'totalBulanIni'     => $bulanIni,
            'module'            => $activeModule,
            'backUrl'           => $backUrl,
            'backLabel'         => $backLabel,
            'ttdWakaUri'        => QrCodeService::generateWakaQrDataUri('pengeluaran-bhp'),
        ]);
    }

    /**
     * Export PDF Laporan Pengeluaran BHP
     */
    public function pengeluaranBhpPdf(Request $request)
    {
        return app(\App\Http\Controllers\PengeluaranBhpController::class)->exportPdf($request);
    }

    /**
     * Export Excel Laporan Pengeluaran BHP
     */
    public function pengeluaranBhpExcel(Request $request)
    {
        return app(\App\Http\Controllers\PengeluaranBhpController::class)->exportExcel($request);
    }

    /**
     * Tampilkan Laporan Rekapitulasi Penerimaan Barang Habis Pakai (BHP).
     */
    public function penerimaanBhp(Request $request)
    {
        $bulan      = $request->query('bulan', '');
        $tahun      = $request->query('tahun', date('Y'));
        $asetId     = $request->query('aset_id', '');
        $kategori   = $request->query('kategori', '');
        $sumberDana = $request->query('sumber_dana', '');

        $query = PenerimaanBhp::with(['aset', 'pencatat'])
            ->orderBy('tanggal_masuk', 'desc')
            ->orderBy('id', 'desc');

        if ($tahun) {
            $query->whereYear('tanggal_masuk', $tahun);
        }

        if ($bulan) {
            $query->whereMonth('tanggal_masuk', $bulan);
        }

        if ($asetId) {
            $query->where('aset_id', $asetId);
        }

        if ($sumberDana) {
            $query->where('sumber_dana', $sumberDana);
        }

        $allPenerimaan = $query->get();

        if ($kategori) {
            $allPenerimaan = $allPenerimaan->filter(function ($item) use ($kategori) {
                return ($item->aset->kategori ?? '') === $kategori;
            })->values();
        }

        // 1. Data Riwayat Transaksi Detail
        $transaksi = $allPenerimaan->map(function ($item, $index) {
            $tgl = $item->tanggal_masuk instanceof Carbon
                ? $item->tanggal_masuk->format('Y-m-d')
                : substr((string)$item->tanggal_masuk, 0, 10);

            $kemasanText = '';
            if ($item->jumlah_kemasan && $item->satuan_kemasan) {
                $kemasanText = $item->jumlah_kemasan . ' ' . $item->satuan_kemasan;
            }

            return [
                'id'              => $item->id,
                'no'              => $index + 1,
                'tanggal_masuk'   => $tgl,
                'aset_id'         => $item->aset_id,
                'nama_barang'     => $item->aset->nama_aset ?? 'Barang Dihapus',
                'kode_barang'     => $item->aset->kode_barang ?? $item->aset->kode_aset ?? '-',
                'kategori'        => $item->aset->kategori ?? 'Habis Pakai',
                'no_dokumen'      => $item->no_dokumen ?: '-',
                'jumlah_kemasan'  => $item->jumlah_kemasan,
                'satuan_kemasan'  => $item->satuan_kemasan ?: $item->satuan,
                'isi_per_kemasan' => (int)($item->isi_per_kemasan ?: 1),
                'kemasan'         => $kemasanText,
                'jumlah'          => (int)$item->jumlah,
                'satuan'          => $item->satuan ?: ($item->aset->satuan ?? 'Pcs'),
                'harga_kemasan'   => (float)($item->harga_kemasan ?? 0),
                'harga_satuan'    => (float)($item->harga_satuan ?? 0),
                'total_nilai'     => (float)($item->total_nilai ?? 0),
                'vendor'          => $item->vendor ?: ($item->sumber_dana ?: '-'),
                'sumber_dana'     => $item->sumber_dana ?: '-',
                'keterangan'      => $item->keterangan ?: '-',
                'dicatat_oleh'    => $item->pencatat->name ?? '-',
                'stok_sekarang'   => (int)($item->aset->jumlah ?? 0),
            ];
        });

        // 2. Data Rekapitulasi Agregat per Barang
        $rekapBarang = $allPenerimaan->groupBy('aset_id')->map(function ($items, $asetId) {
            $first = $items->first();
            $aset = $first->aset;

            $riwayat = $items->sortBy('tanggal_masuk')->map(function ($trx) use ($aset, $first) {
                $tgl = $trx->tanggal_masuk instanceof Carbon
                    ? $trx->tanggal_masuk->format('d/m/Y')
                    : substr((string)$trx->tanggal_masuk, 0, 10);

                $kemasanText = '';
                if ($trx->jumlah_kemasan && $trx->satuan_kemasan) {
                    $kemasanText = $trx->jumlah_kemasan . ' ' . $trx->satuan_kemasan;
                }

                return [
                    'tanggal'        => $tgl,
                    'jumlah'         => (int)$trx->jumlah,
                    'satuan'         => $trx->satuan ?: ($aset->satuan ?? ($first->satuan ?? 'Pcs')),
                    'kemasan'        => $kemasanText,
                    'no_dokumen'     => $trx->no_dokumen ?: '-',
                    'harga_satuan'   => (float)($trx->harga_satuan ?? 0),
                    'total_nilai'    => (float)($trx->total_nilai ?? 0),
                ];
            })->values();

            return [
                'aset_id'               => $asetId,
                'nama_barang'           => $aset?->nama_aset ?? 'Barang Dihapus',
                'kode_barang'           => $aset?->kode_barang ?? $aset?->kode_aset ?? '-',
                'kategori'              => $aset?->kategori ?? 'Habis Pakai',
                'satuan'                => $aset?->satuan ?? ($first->satuan ?? 'Pcs'),
                'satuan_kemasan'        => $aset?->satuan_kemasan ?: $first->satuan_kemasan,
                'isi_per_kemasan'       => (int)($aset?->isi_per_kemasan ?: ($first->isi_per_kemasan ?: 1)),
                'riwayat_masuk'         => $riwayat,
                'frekuensi_masuk'       => $items->count(),
                'total_kuantitas'       => (int)$items->sum('jumlah'),
                'total_nilai'           => (float)$items->sum('total_nilai'),
                'stok_sekarang'         => (int)($aset?->jumlah ?? 0),
            ];
        })->values()->sortBy('nama_barang')->values();

        // Daftar barang habis pakai untuk filter dropdown
        $barangList = Aset::where('jenis_aset', 'Barang Habis Pakai')
            ->orderBy('nama_aset')
            ->get(['id', 'nama_aset', 'kode_barang', 'kode_aset', 'satuan', 'kategori'])
            ->map(fn($a) => [
                'id'          => $a->id,
                'nama_barang' => $a->nama_aset,
                'kode_barang' => $a->kode_barang ?? $a->kode_aset ?? '-',
                'satuan'      => $a->satuan ?? 'Pcs',
                'kategori'    => $a->kategori ?? 'Habis Pakai',
            ]);

        // Daftar tahun dari histori penerimaan
        $tahunsDb = PenerimaanBhp::selectRaw('YEAR(tanggal_masuk) as thn')
            ->distinct()
            ->pluck('thn')
            ->filter()
            ->map(fn($t) => (string)$t)
            ->toArray();
        $allTahuns = array_unique(array_merge([date('Y')], $tahunsDb));
        rsort($allTahuns);

        // Kategori list unik
        $kategoriList = Aset::where('jenis_aset', 'Barang Habis Pakai')
            ->whereNotNull('kategori')
            ->distinct()
            ->pluck('kategori')
            ->filter()
            ->values()
            ->toArray();

        // Sumber dana list unik
        $sumberDanaList = PenerimaanBhp::whereNotNull('sumber_dana')
            ->distinct()
            ->pluck('sumber_dana')
            ->filter()
            ->values()
            ->toArray();

        // Statistik
        $totalTransaksi = $transaksi->count();
        $totalUnitMasuk = $transaksi->sum('jumlah');
        $totalNilaiMasuk = (float)$transaksi->sum('total_nilai');
        $totalJenisBarang = $rekapBarang->count();

        return Inertia::render('Laporan/PenerimaanBhp', [
            'rekapBarang'       => $rekapBarang,
            'transaksiList'     => $transaksi,
            'barangList'        => $barangList,
            'kategoriList'      => $kategoriList,
            'sumberDanaList'    => $sumberDanaList,
            'tahuns'            => array_values($allTahuns),
            'filterTahun'       => (string)$tahun,
            'filterBulan'       => (string)$bulan,
            'filterBarang'      => (string)$asetId,
            'filterKategori'    => (string)$kategori,
            'filterSumberDana'  => (string)$sumberDana,
            'totalTransaksi'    => $totalTransaksi,
            'totalUnitMasuk'    => $totalUnitMasuk,
            'totalNilaiMasuk'   => $totalNilaiMasuk,
            'totalJenisBarang'  => $totalJenisBarang,
            'ttdWakaUri'        => QrCodeService::generateWakaQrDataUri('penerimaan-bhp'),
        ]);
    }

    /**
     * Export PDF Laporan Rekapitulasi Penerimaan BHP
     */
    public function penerimaanBhpPdf(Request $request)
    {
        return app(\App\Http\Controllers\HistoriPenerimaanBhpController::class)->exportPdf($request);
    }

    /**
     * Export Excel Laporan Rekapitulasi Penerimaan BHP
     */
    public function penerimaanBhpExcel(Request $request)
    {
        return app(\App\Http\Controllers\HistoriPenerimaanBhpController::class)->exportExcel($request);
    }

    /**
     * Helper pembuat data Dokumen Berita Acara Resmi (BAST)
     */
    private function getBeritaAcaraDocuments()
    {
        Carbon::setLocale('id');

        // 1. Dokumen Distribusi Aset (Format Khusus Penyaluran / Penempatan Aset dari Sarpras)
        $distribusiGroups = DistribusiAset::with(['aset', 'keRuangan', 'dicatatOleh'])
            ->orderByDesc('id')
            ->get()
            ->groupBy('kode_distribusi')
            ->map(function ($items, $kode) {
                $first = $items->first();
                $date = $first->tanggal_distribusi ? Carbon::parse($first->tanggal_distribusi)->locale('id') : Carbon::now()->locale('id');
                $tahun = $date->format('Y');

                return [
                    'id'                  => 'dist-' . $kode,
                    'tipe'                => 'distribusi',
                    'tipeLabel'           => 'Serah Terima Distribusi Aset',
                    'nomor'               => $kode,
                    'kode_transaksi'      => $kode,
                    'tanggal'             => $date->translatedFormat('d F Y'),
                    'hari_tanggal'        => $date->translatedFormat('l, d F Y'),
                    'hari'                => $date->translatedFormat('l'),
                    'tgl_angka'           => $date->translatedFormat('d'),
                    'bulan'               => $date->translatedFormat('F'),
                    'tahun'               => $tahun,
                    'judul_utama'         => 'BERITA ACARA',
                    'sub_judul'           => 'SERAH TERIMA BARANG',
                    'judul'               => 'BERITA ACARA SERAH TERIMA DISTRIBUSI ASET',
                    'kategori_badge'      => 'Distribusi Ruangan',
                    'ttd_waka_uri'        => QrCodeService::generateWakaQrDataUri('bast-distribusi', $kode),
                    'alasan'              => $first->keterangan ?: 'Penyaluran dan penempatan inventaris operasional ruangan sekolah',
                    'pihak_penyerah'      => [
                        'label'      => 'Pihak Yang Menyerahkan',
                        'sig_role'   => 'Yang Menyerahkan :',
                        'sig_sub'    => 'PIHAK PERTAMA',
                        'nama'       => 'Sendy Trias Nugraha, S.Kom',
                        'nip'        => '198301042015021001',
                        'jabatan'    => 'Wakil Kepala Sekolah Bidang Sarana dan Prasarana',
                        'unit'       => 'SMK Negeri 1 Gorontalo',
                        'unit_label' => 'Unit Kerja',
                        'sebutan'    => 'PIHAK PERTAMA',
                    ],
                    'pihak_penerima'      => [
                        'label'      => 'Pihak Yang Menerima',
                        'sig_role'   => 'Yang Menerima :',
                        'sig_sub'    => 'PIHAK KEDUA',
                        'nama'       => $first->nama_pihak_kedua ?: 'Penanggung Jawab Ruangan',
                        'nip'        => '-',
                        'jabatan'    => $first->jabatan_pihak_kedua ?: 'Penanggung Jawab Ruangan',
                        'unit'       => $first->keRuangan->nama_ruangan ?? 'Ruangan Penerima',
                        'unit_label' => 'Lokasi/Ruangan',
                        'sebutan'    => 'PIHAK KEDUA',
                        'ttd_penerima_uri' => !empty($first->ttd_pihak_kedua) ? QrCodeService::generateDataUri(url("/verifikasi-distribusi/{$kode}"), 100, 'smk') : null,
                    ],
                    'transisi'            => 'PIHAK PERTAMA menyerahkan barang kepada PIHAK KEDUA, dan PIHAK KEDUA menyatakan telah menerima barang dari PIHAK PERTAMA berupa daftar terlampir :',
                    'pernyataan'          => 'Demikianlah berita acara serah terima barang ini di perbuat oleh kedua belah pihak, adapun barang-barang tersebut dalam keadaan baik dan cukup, sejak penandatanganan berita acara ini, maka barang tersebut, menjadi tanggung jawab PIHAK KEDUA, memelihara / merawat dengan baik serta dipergunakan untuk keperluan (tempat dimana barang itu dibutuhkan).',
                    'items'               => $items->map(function ($it, $idx) {
                        return [
                            'no'          => $idx + 1,
                            'kode'        => $it->aset->kode_aset ?? $it->aset->kode_barang ?? '-',
                            'nama'        => $it->aset->nama_aset ?? '(Aset)',
                            'spesifikasi' => $it->aset->spesifikasi ?? ($it->aset->merek_tipe ?? '-'),
                            'ruangan'     => $it->keRuangan->nama_ruangan ?? '-',
                            'kondisi'     => $it->aset->kondisi_barang ?? ucwords(str_replace('_', ' ', $it->aset->kondisi ?? 'Baik')),
                            'jumlah'      => $it->jumlah ?? 1,
                        ];
                    })->values(),
                ];
            })
            ->values();

        // 2. Dokumen Mutasi Antar Ruangan (Format Khusus Pemindahan Fisik & Pengalihan KIR)
        $mutasiGroups = MutasiAset::with(['aset', 'dariRuangan', 'keRuangan', 'pengaju', 'penyetuju'])
            ->orderByDesc('id')
            ->get()
            ->groupBy(function ($m) {
                return $m->kode_mutasi ?: ('MUT/' . date('Y') . '/' . str_pad($m->id, 3, '0', STR_PAD_LEFT));
            })
            ->map(function ($items, $kode) {
                $first = $items->first();
                $date = $first->tanggal_mutasi ? Carbon::parse($first->tanggal_mutasi)->locale('id') : Carbon::now()->locale('id');
                $tahun = $date->format('Y');
                $nomorBa = 'BA-MUT/' . $tahun . '/' . $kode;

                return [
                    'id'                  => 'mut-' . $kode,
                    'tipe'                => 'mutasi',
                    'tipeLabel'           => 'Mutasi Aset Antar Ruangan',
                    'nomor'               => $nomorBa,
                    'kode_transaksi'      => $kode,
                    'tanggal'             => $date->translatedFormat('d F Y'),
                    'hari_tanggal'        => $date->translatedFormat('l, d F Y'),
                    'hari'                => $date->translatedFormat('l'),
                    'tgl_angka'           => $date->translatedFormat('d'),
                    'bulan'               => $date->translatedFormat('F'),
                    'tahun'               => $tahun,
                    'judul_utama'         => 'BERITA ACARA MUTASI INVENTARIS RUANGAN',
                    'sub_judul'           => null,
                    'judul'               => 'BERITA ACARA MUTASI INVENTARIS RUANGAN',
                    'kategori_badge'      => 'Mutasi Antar Ruangan',
                    'ttd_waka_uri'        => QrCodeService::generateWakaQrDataUri('berita-acara', $kode),
                    'alasan'              => $first->alasan ?: ($first->catatan ?: 'Penataan dan optimalisasi fungsi sarana prasarana sekolah'),
                    'pihak_penyerah'      => [
                        'label'      => 'Pihak Yang Menyerahkan',
                        'sig_role'   => 'Yang Menyerahkan :',
                        'sig_sub'    => 'PENANGGUNG JAWAB SEBELUMNYA',
                        'nama'       => $first->penanggung_jawab_sebelumnya ?: 'Penanggung Jawab Asal',
                        'nip'        => '-',
                        'jabatan'    => 'Penanggung Jawab Ruangan Asal',
                        'unit'       => $first->dariRuangan->nama_ruangan ?? 'Ruangan Asal',
                        'unit_label' => 'Ruangan Asal',
                        'sebutan'    => 'PIHAK PERTAMA (Yang Menyerahkan)',
                        'sub_info'   => 'PJ Ruangan ' . ($first->dariRuangan->nama_ruangan ?? 'Asal'),
                        'ttd_penerima_uri' => !empty($first->ttd_penanggung_jawab_sebelumnya) ? QrCodeService::generateDataUri(url("/verifikasi-mutasi/{$kode}"), 100, 'smk') : null,
                    ],
                    'pihak_penerima'      => [
                        'label'      => 'Pihak Yang Menerima',
                        'sig_role'   => 'Yang Menerima :',
                        'sig_sub'    => 'PENANGGUNG JAWAB BARU',
                        'nama'       => $first->penanggung_jawab_baru ?: 'Penanggung Jawab Baru',
                        'nip'        => '-',
                        'jabatan'    => 'Penanggung Jawab Ruangan Baru',
                        'unit'       => $first->keRuangan->nama_ruangan ?? 'Ruangan Tujuan',
                        'unit_label' => 'Ruangan Tujuan',
                        'sebutan'    => 'PIHAK KEDUA (Yang Menerima)',
                        'sub_info'   => 'PJ Ruangan ' . ($first->keRuangan->nama_ruangan ?? 'Baru'),
                        'ttd_penerima_uri' => !empty($first->ttd_penanggung_jawab_baru) ? QrCodeService::generateDataUri(url("/verifikasi-mutasi/{$kode}"), 100, 'smk') : null,
                    ],
                    'mengetahui'          => [
                        'sig_role'   => 'Mengetahui & Menyetujui :',
                        'sig_sub'    => 'WAKIL KEPALA SEKOLAH BIDANG SARPRAS',
                        'nama'       => 'Sendy Trias Nugraha, S.Kom',
                        'nip'        => '198301042015021001',
                        'jabatan'    => 'Wakil Kepala Sekolah Bidang Sarana & Prasarana',
                    ],
                    'transisi'            => 'PIHAK PERTAMA telah menyerahkan barang inventaris sekolah kepada PIHAK KEDUA, dan PIHAK KEDUA menyatakan telah menerima barang inventaris tersebut dari PIHAK PERTAMA dalam keadaan baik dan lengkap untuk ditempatkan pada ruangan baru, dengan rincian sebagai berikut:',
                    'pernyataan'          => 'Demikianlah Berita Acara Mutasi Inventaris Ruangan ini dibuat dengan sebenarnya oleh kedua belah pihak. Sejak ditandatanganinya berita acara ini, fisik barang resmi berpindah dan tanggung jawab pemeliharaan berada pada PIHAK KEDUA, serta pencatatan pada Kartu Inventaris Ruangan (KIR) kedua ruangan resmi diperbarui.',
                    'items'               => $items->map(function ($m, $idx) {
                        return [
                            'no'             => $idx + 1,
                            'kode'           => $m->aset->kode_aset ?? $m->aset->kode_barang ?? '-',
                            'nama'           => $m->aset->nama_aset ?? '(Aset Mutasi)',
                            'spesifikasi'    => $m->aset->spesifikasi ?? ($m->aset->merek_tipe ?? '-'),
                            'ruangan_asal'   => $m->dariRuangan->nama_ruangan ?? '-',
                            'ruangan_tujuan' => $m->keRuangan->nama_ruangan ?? '-',
                            'kondisi'        => $m->aset->kondisi_barang ?? ucwords(str_replace('_', ' ', $m->aset->kondisi ?? 'Baik')),
                            'alasan'         => $m->alasan ?: ($m->catatan ?: 'Penataan Ruangan'),
                            'jumlah'         => $m->jumlah ?? 1,
                        ];
                    })->values(),
                ];
            })
            ->values();

        // 3. Dokumen Pengeluaran Barang Habis Pakai (BHP)
        $bhpGroups = PengeluaranBhp::with(['aset', 'pencatat'])
            ->orderByDesc('id')
            ->get()
            ->groupBy('kode_pengeluaran')
            ->map(function ($items, $kode) {
                $first = $items->first();
                $date = $first->tanggal_keluar ? Carbon::parse($first->tanggal_keluar)->locale('id') : Carbon::now()->locale('id');
                $tahun = $date->format('Y');
                $nomorBa = 'BAST-BHP/' . $tahun . '/' . $kode;

                return [
                    'id'                  => 'bhp-' . $kode,
                    'tipe'                => 'pengeluaran_bhp',
                    'tipeLabel'           => 'Serah Terima Pengeluaran BHP',
                    'nomor'               => $nomorBa,
                    'kode_transaksi'      => $kode,
                    'tanggal'             => $date->translatedFormat('d F Y'),
                    'hari_tanggal'        => $date->translatedFormat('l, d F Y'),
                    'hari'                => $date->translatedFormat('l'),
                    'tgl_angka'           => $date->translatedFormat('d'),
                    'bulan'               => $date->translatedFormat('F'),
                    'tahun'               => $tahun,
                    'judul_utama'         => 'BERITA ACARA',
                    'sub_judul'           => 'SERAH TERIMA BARANG HABIS PAKAI',
                    'judul'               => 'BERITA ACARA SERAH TERIMA BARANG HABIS PAKAI',
                    'kategori_badge'      => 'Pengeluaran BHP',
                    'ttd_waka_uri'        => QrCodeService::generateWakaQrDataUri('bast-bhp', $kode),
                    'alasan'              => $first->keterangan ?: 'Keperluan Operasional Pembelajaran / Sekolah',
                    'pihak_penyerah'      => [
                        'label'      => 'Pihak Yang Menyerahkan',
                        'sig_role'   => 'Yang Menyerahkan :',
                        'sig_sub'    => 'PIHAK PERTAMA',
                        'nama'       => 'Sendy Trias Nugraha, S.Kom',
                        'nip'        => '198301042015021001',
                        'jabatan'    => 'Wakil Kepala Sekolah Bidang Sarana dan Prasarana',
                        'unit'       => 'SMK Negeri 1 Gorontalo',
                        'unit_label' => 'Unit Kerja',
                        'sebutan'    => 'PIHAK PERTAMA',
                    ],
                    'pihak_penerima'      => [
                        'label'      => 'Pihak Yang Menerima',
                        'sig_role'   => 'Yang Menerima :',
                        'sig_sub'    => 'PIHAK KEDUA',
                        'nama'       => $first->penerima ?: 'Penerima Barang',
                        'nip'        => '-',
                        'jabatan'    => $first->jabatan_penerima ?: 'Guru / Pegawai Sekolah',
                        'unit'       => $first->keterangan ?: 'Keperluan Operasional Pembelajaran / Sekolah',
                        'unit_label' => 'Keperluan / Keterangan',
                        'sebutan'    => 'PIHAK KEDUA',
                        'ttd_penerima_uri' => !empty($first->ttd_penerima) ? QrCodeService::generateDataUri(url("/verifikasi-ttd/{$kode}"), 100, 'smk') : null,
                    ],
                    'transisi'            => 'PIHAK PERTAMA menyerahkan barang persediaan habis pakai kepada PIHAK KEDUA, dan PIHAK KEDUA menyatakan telah menerima barang tersebut dari PIHAK PERTAMA dalam keadaan baik dan lengkap berupa daftar rincian terlampir :',
                    'pernyataan'          => 'Demikianlah Berita Acara Serah Terima Barang Habis Pakai ini diperbuat oleh kedua belah pihak dengan sebenarnya. Barang persediaan tersebut telah diserahkan dan diterima dalam keadaan baik serta menjadi tanggung jawab PIHAK KEDUA untuk dipergunakan sebagaimana mestinya.',
                    'items'               => $items->map(function ($it, $idx) {
                        return [
                            'no'          => $idx + 1,
                            'kode'        => $it->aset->kode_barang ?? '-',
                            'nama'        => $it->aset->nama_aset ?? '(Barang Dihapus)',
                            'spesifikasi' => $it->aset->spesifikasi ?? '-',
                            'kategori'    => $it->aset->kategori ?? 'Habis Pakai',
                            'jumlah'      => $it->jumlah ?? 1,
                            'satuan'      => $it->satuan ?: ($it->aset->satuan ?? 'Pcs'),
                        ];
                    })->values(),
                ];
            })
            ->values();

        // 4. Dokumen Peminjaman (Format Khusus Pinjam Pakai Sementara & Batas Waktu)
        $peminjamanDocs = Peminjaman::with(['aset', 'peminjam', 'ruangan'])
            ->orderByDesc('id')
            ->get()
            ->map(function ($p) {
                $date = $p->tanggal_pinjam ? Carbon::parse($p->tanggal_pinjam)->locale('id') : Carbon::now()->locale('id');
                $tglKembali = $p->tanggal_kembali_rencana ? Carbon::parse($p->tanggal_kembali_rencana)->locale('id') : null;
                $tglKembaliFormatted = $tglKembali ? $tglKembali->translatedFormat('d F Y') : '-';
                $nomor = $p->kode_peminjaman ?: ('BA-PINJ/' . $date->format('Y') . '/' . str_pad($p->id, 3, '0', STR_PAD_LEFT));

                return [
                    'id'                  => 'pinj-' . $p->id,
                    'tipe'                => 'peminjaman',
                    'tipeLabel'           => 'Pinjam Pakai Aset',
                    'nomor'               => $nomor,
                    'tanggal'             => $date->translatedFormat('d F Y'),
                    'hari_tanggal'        => $date->translatedFormat('l, d F Y'),
                    'hari'                => $date->translatedFormat('l'),
                    'tgl_angka'           => $date->translatedFormat('d'),
                    'bulan'               => $date->translatedFormat('F'),
                    'tahun'               => $date->format('Y'),
                    'tanggal_kembali'     => $tglKembaliFormatted,
                    'judul_utama'         => 'BERITA ACARA',
                    'sub_judul'           => 'PINJAM PAKAI ASET & FASILITAS',
                    'judul'               => 'BERITA ACARA PINJAM PAKAI ASET',
                    'kategori_badge'      => 'Pinjam Pakai Sementara',
                    'ttd_waka_uri'        => QrCodeService::generateWakaQrDataUri('berita-acara', $nomor),
                    'alasan'              => $p->keperluan ?: 'Kegiatan operasional / kedinasan sekolah',
                    'pihak_penyerah'      => [
                        'label'      => 'Pemberi Pinjaman (Sarpras)',
                        'sig_role'   => 'Yang Menyerahkan :',
                        'sig_sub'    => 'PENGELOLA SARPRAS',
                        'nama'       => 'Sendy Trias Nugraha, S.Kom',
                        'nip'        => '198301042015021001',
                        'jabatan'    => 'Wakil Kepala Sekolah Bidang Sarana & Prasarana',
                        'unit'       => 'SMK Negeri 1 Gorontalo',
                        'unit_label' => 'Unit Kerja',
                        'sebutan'    => 'PIHAK PERTAMA (Yang Menyerahkan)',
                    ],
                    'pihak_penerima'      => [
                        'label'      => 'Pihak Peminjam',
                        'sig_role'   => 'Yang Menerima :',
                        'sig_sub'    => 'PIHAK PEMINJAM',
                        'nama'       => $p->nama_peminjam ?: ($p->peminjam->name ?? 'Peminjam'),
                        'nip'        => $p->identitas_peminjam ?: '-',
                        'jabatan'    => $p->kategori_peminjam ? ucwords($p->kategori_peminjam) : 'Peminjam / Pemohon',
                        'unit'       => $p->instansi_nama ?? ($p->ruangan->nama_ruangan ?? 'SMK Negeri 1 Gorontalo'),
                        'unit_label' => 'Unit / Ruangan',
                        'sebutan'    => 'PIHAK KEDUA (Yang Menerima)',
                    ],
                    'transisi'            => 'PIHAK PERTAMA menyerahkan barang inventaris kepada PIHAK KEDUA untuk dipinjam sementara, dan PIHAK KEDUA menyatakan telah menerima barang pinjaman tersebut dari PIHAK PERTAMA dalam keadaan baik dan lengkap dengan batas waktu pengembalian yang disepakati, berupa daftar rincian terlampir :',
                    'pernyataan'          => 'Demikianlah Berita Acara Pinjam Pakai Aset ini dibuat dengan sebenarnya oleh kedua belah pihak. Peminjam bertanggung jawab penuh atas keamanan dan pemeliharaan barang selama masa peminjaman, serta wajib mengembalikan aset dalam kondisi baik tepat waktu sesuai batas pengembalian (' . $tglKembaliFormatted . ').',
                    'items'               => [
                        [
                            'no'            => 1,
                            'kode'          => $p->aset->kode_aset ?? $p->aset->kode_barang ?? '-',
                            'nama'          => $p->aset->nama_aset ?? '(Aset Pinjam)',
                            'spesifikasi'   => $p->aset->spesifikasi ?? ($p->aset->merek_tipe ?? '-'),
                            'jumlah'        => $p->jumlah ?? 1,
                            'kondisi_awal'  => $p->kondisi_awal ?: ($p->aset->kondisi_barang ?? 'Baik'),
                            'batas_kembali' => $tglKembaliFormatted,
                            'keperluan'     => $p->keperluan ?: 'Kegiatan Operasional',
                        ]
                    ],
                ];
            });

        // 5. Dokumen Penghapusan (Format Khusus Pemeriksaan & Usulan Penghapusan Buku Aset)
        $penghapusanDocs = PenghapusanAset::with(['aset', 'user'])
            ->where('status', 'disetujui')
            ->orderByDesc('id')
            ->get()
            ->map(function ($ph) {
                $date = $ph->tanggal_persetujuan ? Carbon::parse($ph->tanggal_persetujuan)->locale('id') : Carbon::now()->locale('id');
                $nomor = 'BA-HPS/' . date('Y') . '/' . str_pad($ph->id, 3, '0', STR_PAD_LEFT);
                $nilaiFormatted = isset($ph->aset->nilai_perolehan) ? 'Rp ' . number_format($ph->aset->nilai_perolehan, 0, ',', '.') : '-';

                return [
                    'id'                  => 'hapus-' . $ph->id,
                    'tipe'                => 'penghapusan',
                    'tipeLabel'           => 'Penghapusan Aset Rusak',
                    'nomor'               => $nomor,
                    'tanggal'             => $date->translatedFormat('d F Y'),
                    'hari_tanggal'        => $date->translatedFormat('l, d F Y'),
                    'hari'                => $date->translatedFormat('l'),
                    'tgl_angka'           => $date->translatedFormat('d'),
                    'bulan'               => $date->translatedFormat('F'),
                    'tahun'               => $date->format('Y'),
                    'judul_utama'         => 'BERITA ACARA',
                    'sub_judul'           => 'PEMERIKSAAN & PENGHAPUSAN ASET',
                    'judul'               => 'BERITA ACARA PEMERIKSAAN & PENGHAPUSAN ASET',
                    'kategori_badge'      => 'Usulan Penghapusan Aset',
                    'ttd_waka_uri'        => QrCodeService::generateWakaQrDataUri('berita-acara', $nomor),
                    'alasan'              => $ph->alasan ?: 'Kondisi fisik rusak berat dan tidak ekonomis lagi untuk diperbaiki',
                    'pihak_penyerah'      => [
                        'label'      => 'Verifikator Lapangan',
                        'sig_role'   => 'Tim Pemeriksa :',
                        'sig_sub'    => 'PENGURUS BARANG',
                        'nama'       => 'Petugas Pengurus Barang',
                        'nip'        => '-',
                        'jabatan'    => 'Pengurus Barang Inventaris',
                        'unit'       => 'SMK Negeri 1 Gorontalo',
                        'unit_label' => 'Unit Kerja',
                        'sebutan'    => 'PIHAK PERTAMA',
                    ],
                    'pihak_penerima'      => [
                        'label'      => 'Ketua Tim Pemeriksa',
                        'sig_role'   => 'Ketua Tim Pemeriksa :',
                        'sig_sub'    => 'WAKA SARANA & PRASARANA',
                        'nama'       => 'Sendy Trias Nugraha, S.Kom',
                        'nip'        => '198301042015021001',
                        'jabatan'    => 'Wakil Kepala Sekolah Bidang Sarana & Prasarana',
                        'unit'       => 'SMK Negeri 1 Gorontalo',
                        'unit_label' => 'Unit Kerja',
                        'sebutan'    => 'PIHAK KEDUA',
                    ],
                    'mengesahkan'         => [
                        'sig_role' => 'Menyetujui & Mengesahkan :',
                        'sig_sub'  => 'KEPALA SMK NEGERI 1 GORONTALO',
                        'nama'     => 'Kepala SMK Negeri 1 Gorontalo',
                        'nip'      => '-',
                        'jabatan'  => 'Kepala Sekolah',
                    ],
                    'transisi'            => 'Berdasarkan pemeriksaan fisik lapangan, PIHAK PERTAMA dan PIHAK KEDUA menyatakan bahwa barang inventaris di bawah ini telah diperiksa dan diusulkan untuk penghapusan dari buku inventaris sekolah, dengan rincian sebagai berikut :',
                    'pernyataan'          => 'Berdasarkan hasil pemeriksaan fisik lapangan, barang inventaris di atas dinyatakan rusak berat dan tidak ekonomis untuk diperbaiki. Berita acara ini diterbitkan sebagai dasar usulan penghapusan aset dari Buku Induk Inventaris Sekolah sesuai ketentuan pengelolaan aset daerah.',
                    'items'               => [
                        [
                            'no'              => 1,
                            'kode'            => $ph->aset->kode_aset ?? $ph->aset->kode_barang ?? '-',
                            'nama'            => $ph->aset->nama_aset ?? '(Aset Dihapus)',
                            'spesifikasi'     => $ph->aset->spesifikasi ?? ($ph->aset->merek_tipe ?? '-'),
                            'tahun_pengadaan' => $ph->aset->tahun_pengadaan ?? '-',
                            'kondisi'         => 'Rusak Berat (Afkir)',
                            'nilai_perolehan' => $nilaiFormatted,
                            'alasan'          => $ph->alasan ?: 'Rusak Berat / Tidak Ekonomis Diperbaiki',
                            'jumlah'          => $ph->aset->jumlah ?? 1,
                        ]
                    ],
                ];
            });

        // Gabungkan semua dokumen berita acara riil
        return collect()
            ->concat($distribusiGroups)
            ->concat($mutasiGroups)
            ->concat($bhpGroups)
            ->concat($peminjamanDocs)
            ->concat($penghapusanDocs)
            ->values();
    }
}
