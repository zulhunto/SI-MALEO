<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\PenerimaanBhp;
use App\Models\Pengaturan;
use App\Exports\PenerimaanBhpExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;

class HistoriPenerimaanBhpController extends Controller
{
    private function authorizeAccess(): void
    {
        $user = Auth::user();
        if (!$user) {
            abort(401);
        }

        if ($user->role === 'admin' || $user->role === 'waka' || $user->role === 'kepsek') {
            return;
        }

        if ($user->role === 'operator' || $user->role === 'sarpras') {
            if ($user->canAccessMenu('histori_penerimaan_bhp') || $user->canAccessMenu('laporan')) {
                return;
            }
            abort(403, 'Tipe operator Anda tidak memiliki hak akses untuk modul Histori Penerimaan BHP. Modul ini khusus untuk Operator BHP.');
        }

        abort(403, 'Akses dibatasi.');
    }

    /**
     * Tampilkan data dan riwayat transaksi penerimaan persediaan BHP.
     */
    public function index(Request $request)
    {
        $this->authorizeAccess();

        $search = $request->query('search', '');
        $bulan  = $request->query('bulan', '');
        $tahun  = $request->query('tahun', '');

        $query = PenerimaanBhp::with(['aset', 'pencatat'])
            ->orderBy('tanggal_masuk', 'desc')
            ->orderBy('id', 'desc');

        if (!empty($tahun)) {
            $query->whereYear('tanggal_masuk', $tahun);
        }

        if (!empty($bulan)) {
            $query->whereMonth('tanggal_masuk', $bulan);
        }

        $penerimaan = $query->get()->map(function ($item) {
            $tgl = $item->tanggal_masuk instanceof \Carbon\Carbon
                ? $item->tanggal_masuk->format('Y-m-d')
                : substr((string)$item->tanggal_masuk, 0, 10);

            return [
                'id'              => $item->id,
                'tanggal_masuk'   => $tgl,
                'aset_id'         => $item->aset_id,
                'nama_barang'     => $item->aset->nama_aset ?? 'Barang Dihapus',
                'kategori'        => $item->aset->kategori ?? 'Habis Pakai',
                'no_dokumen'      => $item->no_dokumen ?: '-',
                'jumlah_kemasan'  => $item->jumlah_kemasan,
                'satuan_kemasan'  => $item->satuan_kemasan ?: $item->satuan,
                'isi_per_kemasan' => (int)($item->isi_per_kemasan ?: 1),
                'jumlah'          => (int)$item->jumlah,
                'satuan'          => $item->satuan ?: ($item->aset->satuan ?? 'Pcs'),
                'harga_kemasan'   => (float)($item->harga_kemasan ?? 0),
                'harga_satuan'    => (float)($item->harga_satuan ?? 0),
                'total_nilai'     => (float)($item->total_nilai ?? 0),
                'vendor'          => $item->vendor ?: ($item->sumber_dana ?: '-'),
                'sumber_dana'     => $item->sumber_dana ?: '-',
                'keterangan'      => $item->keterangan ?: '-',
                'dicatat_oleh'    => $item->pencatat->name ?? '-',
                'stok_sekarang'   => $item->aset->jumlah ?? 0,
            ];
        });

        // Filter search in collection
        if ($search) {
            $q = strtolower($search);
            $penerimaan = $penerimaan->filter(function ($item) use ($q) {
                return str_contains(strtolower($item['nama_barang']), $q) ||
                       str_contains(strtolower($item['no_dokumen']), $q) ||
                       str_contains(strtolower($item['vendor']), $q) ||
                       str_contains(strtolower($item['keterangan']), $q) ||
                       str_contains(strtolower($item['dicatat_oleh']), $q);
            })->values();
        }

        // Stats Ringkasan
        $totalTransaksi = $penerimaan->count();
        $totalUnitMasuk = $penerimaan->sum('jumlah');
        $totalNilaiMasuk = $penerimaan->sum('total_nilai');
        $bulanIni = $penerimaan->filter(function ($item) {
            return substr($item['tanggal_masuk'], 0, 7) === date('Y-m');
        })->count();

        return Inertia::render('Operator/PenerimaanBhp/Index', [
            'penerimaanProp'  => $penerimaan,
            'totalTransaksi'  => $totalTransaksi,
            'totalUnitMasuk'  => $totalUnitMasuk,
            'totalNilaiMasuk' => $totalNilaiMasuk,
            'totalBulanIni'   => $bulanIni,
            'filterTahun'     => $tahun,
            'filterBulan'     => $bulan,
        ]);
    }

    /**
     * Helper query untuk filter data penerimaan saat export.
     */
    private function getFilteredPenerimaan(Request $request)
    {
        $search     = $request->query('search', '');
        $bulan      = $request->query('bulan', '');
        $tahun      = $request->query('tahun', '');
        $kategori   = $request->query('kategori', '');
        $sumberDana = $request->query('sumber_dana', '');

        $query = PenerimaanBhp::with(['aset', 'pencatat'])
            ->orderBy('tanggal_masuk', 'asc')
            ->orderBy('id', 'asc');

        if (!empty($tahun)) {
            $query->whereYear('tanggal_masuk', $tahun);
        }

        if (!empty($bulan)) {
            $query->whereMonth('tanggal_masuk', $bulan);
        }

        if (!empty($sumberDana)) {
            $query->where('sumber_dana', $sumberDana);
        }

        $data = $query->get();

        if ($kategori) {
            $data = $data->filter(function ($item) use ($kategori) {
                return ($item->aset->kategori ?? '') === $kategori;
            })->values();
        }

        if ($search) {
            $q = strtolower($search);
            $data = $data->filter(function ($item) use ($q) {
                return str_contains(strtolower($item->aset->nama_aset ?? ''), $q) ||
                       str_contains(strtolower($item->no_dokumen ?? ''), $q) ||
                       str_contains(strtolower($item->vendor ?? ''), $q) ||
                       str_contains(strtolower($item->sumber_dana ?? ''), $q) ||
                       str_contains(strtolower($item->keterangan ?? ''), $q);
            })->values();
        }

        return $data;
    }

    /**
     * Membentuk struktur Laporan Rekapitulasi Barang Habis Pakai (Grouped per Barang dengan Rincian Riwayat Tgl & Qty Masuk).
     */
    private function buildRekapitulasiBhp($data)
    {
        return $data->groupBy('aset_id')->map(function ($items, $asetId) {
            $first = $items->first();
            $aset = $first->aset;

            $riwayat = $items->sortBy('tanggal_masuk')->map(function ($trx) use ($aset, $first) {
                $tgl = $trx->tanggal_masuk instanceof \Carbon\Carbon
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
                'kategori'              => $aset?->kategori ?? 'Habis Pakai',
                'satuan'                => $aset?->satuan ?? ($first->satuan ?? 'Pcs'),
                'satuan_kemasan'        => $aset?->satuan_kemasan ?: $first->satuan_kemasan,
                'isi_per_kemasan'       => (int)($aset?->isi_per_kemasan ?: ($first->isi_per_kemasan ?: 1)),
                'riwayat_masuk'         => $riwayat,
                'frekuensi_masuk'       => $items->count(),
                'total_kuantitas'       => $items->sum('jumlah'),
                'total_nilai'           => $items->sum('total_nilai'),
                'stok_sekarang'         => $aset?->jumlah ?? 0,
            ];
        })->values()->sortBy('nama_barang')->values();
    }

    /**
     * Export PDF Laporan Rekapitulasi Barang Habis Pakai (Download Langsung).
     */
    public function exportPdf(Request $request)
    {
        $this->authorizeAccess();

        $tahun = $request->query('tahun', '');
        $bulan = $request->query('bulan', '');

        $data = $this->getFilteredPenerimaan($request);
        $rekapBarang = $this->buildRekapitulasiBhp($data);
        $appSetting = Pengaturan::first();

        $pdf = Pdf::loadView('exports.penerimaan-bhp-pdf', [
            'rekapBarang' => $rekapBarang,
            'tahun'       => $tahun,
            'bulan'       => $bulan,
            'appSetting'  => $appSetting,
        ])->setPaper('a4', 'landscape');

        $filename = 'Laporan_Rekapitulasi_BHP';
        if ($bulan) {
            $namaBulan = \Carbon\Carbon::create()->month((int)$bulan)->translatedFormat('F');
            $filename .= "_{$namaBulan}";
        }
        if ($tahun) {
            $filename .= "_{$tahun}";
        }
        $filename .= '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Export Excel Laporan Rekapitulasi Barang Habis Pakai (Download Langsung).
     */
    public function exportExcel(Request $request)
    {
        $this->authorizeAccess();

        $tahun = $request->query('tahun', '');
        $bulan = $request->query('bulan', '');

        $filename = 'Laporan_Rekapitulasi_BHP';
        if ($bulan) {
            $namaBulan = \Carbon\Carbon::create()->month((int)$bulan)->translatedFormat('F');
            $filename .= "_{$namaBulan}";
        }
        if ($tahun) {
            $filename .= "_{$tahun}";
        }
        $filename .= '.xlsx';

        return Excel::download(
            new PenerimaanBhpExport($request->all()),
            $filename
        );
    }
}
