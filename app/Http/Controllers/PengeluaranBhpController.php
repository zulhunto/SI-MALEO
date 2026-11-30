<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\Guru;
use App\Models\PengeluaranBhp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\PengeluaranBhpExport;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use App\Services\QrCodeService;

class PengeluaranBhpController extends Controller
{
    private function authorizeAccess(): void
    {
        $user = Auth::user();
        if (!$user) {
            abort(401);
        }

        if ($user->role === 'admin') {
            return;
        }

        if ($user->role === 'waka') {
            abort(403, 'Akses dibatasi. Modul Pengeluaran BHP khusus untuk Operator BHP.');
        }

        if ($user->role === 'operator' || $user->role === 'sarpras') {
            if (!$user->canAccessMenu('pengeluaran_bhp')) {
                abort(403, 'Tipe operator Anda tidak memiliki hak akses untuk modul Pengeluaran BHP. Modul ini khusus untuk Operator BHP.');
            }
            return;
        }

        abort(403, 'Akses dibatasi. Modul ini khusus untuk Operator BHP.');
    }

    /**
     * Tampilkan daftar catatan pengeluaran BHP.
     */
    public function index(Request $request)
    {
        $this->authorizeAccess();
        $search = $request->query('search', '');
        $bulan = $request->query('bulan', '');
        $tahun = $request->query('tahun', date('Y'));

        $query = PengeluaranBhp::with(['aset', 'pencatat'])
            ->orderBy('tanggal_keluar', 'desc')
            ->orderBy('id', 'desc');

        // Filter by tahun
        if ($tahun) {
            $query->whereYear('tanggal_keluar', $tahun);
        }

        // Filter by bulan
        if ($bulan) {
            $query->whereMonth('tanggal_keluar', $bulan);
        }

        $allRecords = $query->get();

        // Total barang keluar (unit) across all records in filter
        $totalBarangKeluar = (int) $allRecords->sum('jumlah');

        // Group by kode_pengeluaran so multi-item transactions are unified cleanly
        $pengeluaran = $allRecords->groupBy(function ($item) {
            return $item->kode_pengeluaran ?: 'KLR-ID-' . $item->id;
        })->map(function ($group) {
            $first = $group->first();

            $itemsDetail = $group->map(function ($it) {
                return [
                    'id'          => $it->id,
                    'aset_id'     => $it->aset_id,
                    'nama_barang' => $it->aset->nama_aset ?? '(Barang Dihapus)',
                    'kode_barang' => $it->aset->kode_barang ?? $it->aset->kode_aset ?? '-',
                    'kategori'    => $it->aset->kategori ?? 'Habis Pakai',
                    'jumlah'      => $it->jumlah,
                    'satuan'      => $it->satuan ?? $it->aset->satuan ?? 'Pcs',
                ];
            })->values();

            $names = $group->map(fn($it) => $it->aset->nama_aset ?? '(Barang Dihapus)')->filter()->unique()->values();
            $codes = $group->map(fn($it) => $it->aset->kode_barang ?? $it->aset->kode_aset ?? '-')->filter()->unique()->values();
            $totalUnitInGroup = (int) $group->sum('jumlah');

            $tgl = $first->tanggal_keluar instanceof \Carbon\Carbon
                ? $first->tanggal_keluar->format('Y-m-d')
                : substr((string)$first->tanggal_keluar, 0, 10);

            return [
                'id'               => $first->id,
                'kode_pengeluaran' => $first->kode_pengeluaran ?: ('KLR-' . str_pad($first->id, 6, '0', STR_PAD_LEFT)),
                'no_urut'          => $first->no_urut,
                'tanggal_keluar'   => $tgl,
                'aset_id'          => $first->aset_id,
                'nama_barang'      => $names->implode(', ') ?: '-',
                'kode_barang'      => $codes->implode(', ') ?: '-',
                'jumlah'           => $totalUnitInGroup,
                'satuan'           => $group->count() === 1 ? ($first->satuan ?? $first->aset->satuan ?? 'Pcs') : 'Item',
                'penerima'         => $first->penerima,
                'jabatan_penerima' => $first->jabatan_penerima ?: 'Guru / Pegawai Sekolah',
                'ttd_penerima'     => $first->ttd_penerima,
                'keterangan'       => $first->keterangan,
                'dicatat_oleh'     => $first->pencatat->name ?? '-',
                'stok_sisa'        => $first->aset->jumlah ?? 0,
                'total_item_count' => $group->count(),
                'items_detail'     => $itemsDetail,
            ];
        })->values();

        // Daftar barang habis pakai untuk dropdown form (tampilkan seluruh inventaris BHP)
        $barangList = Aset::where('jenis_aset', 'Barang Habis Pakai')
            ->orderBy('nama_aset')
            ->get()
            ->map(fn($a) => [
                'id'              => $a->id,
                'nama_aset'       => $a->nama_aset,
                'kode_aset'       => $a->kode_barang ?? $a->kode_aset ?? '-',
                'kategori'        => $a->kategori ?? 'Habis Pakai',
                'jumlah'          => $a->jumlah,
                'satuan'          => $a->satuan ?? 'Pcs',
                'satuan_kemasan'  => $a->satuan_kemasan,
                'isi_per_kemasan' => (int)($a->isi_per_kemasan ?? 1),
                'jumlah_kemasan'  => $a->jumlah_kemasan,
            ]);

        // Daftar data guru untuk dropdown penerima (allow custom)
        $gurus = Guru::orderBy('nama', 'asc')->get(['id', 'nama', 'nip']);

        // Stats
        $totalPengeluaran = $pengeluaran->count();
        $bulanIni = $pengeluaran->filter(function ($item) {
            return substr($item['tanggal_keluar'], 0, 7) === date('Y-m');
        })->count();

        return Inertia::render('Operator/PengeluaranBhp/Index', [
            'pengeluaranProp'     => $pengeluaran,
            'barangListProp'      => $barangList,
            'gurusProp'           => $gurus,
            'totalPengeluaran'    => $totalPengeluaran,
            'totalBarangKeluar'   => $totalBarangKeluar,
            'totalBulanIni'       => $bulanIni,
            'filterTahun'         => $tahun,
            'filterBulan'         => $bulan,
        ]);
    }

    /**
     * Tampilkan Buku Catatan / Laporan Pengeluaran BHP khusus dalam konteks Modul Pengeluaran BHP.
     */
    public function laporan(Request $request)
    {
        $this->authorizeAccess();
        return app(LaporanController::class)->pengeluaranBhp($request, 'operator');
    }

    /**
     * Cetak Berita Acara Serah Terima (BAST) Pengeluaran BHP (1 Halaman Print Preview).
     */
    public function printBast($id)
    {
        $this->authorizeAccess();
        $basePengeluaran = PengeluaranBhp::with(['aset', 'pencatat'])->findOrFail($id);

        $pengeluaranList = PengeluaranBhp::with(['aset', 'pencatat'])
            ->where('kode_pengeluaran', $basePengeluaran->kode_pengeluaran)
            ->get();

        $targetKode = $basePengeluaran->kode_pengeluaran ?: $basePengeluaran->id;
        $verificationUrl = url("/verifikasi-ttd/{$targetKode}");

        $qrCodeSvg = null;
        if (!empty($basePengeluaran->ttd_penerima)) {
            try {
                $qrCodeSvg = QrCodeService::generateWithLogo($verificationUrl, 120, 'smk');
            } catch (\Throwable $e) {
                $qrCodeSvg = null;
            }
        }

        return view('exports.pengeluaran-bhp-bast-print', compact('pengeluaranList', 'basePengeluaran', 'verificationUrl', 'qrCodeSvg'));
    }

    /**
     * Halaman Verifikasi Tanda Tangan Digital Pengeluaran BHP (Akses Publik via Scan QR).
     */
    public function verifikasiTtd($kode)
    {
        $basePengeluaran = PengeluaranBhp::with(['aset', 'pencatat'])
            ->where('kode_pengeluaran', $kode)
            ->first();

        // Fallback jika kode adalah ID numerik
        if (!$basePengeluaran && is_numeric($kode)) {
            $basePengeluaran = PengeluaranBhp::with(['aset', 'pencatat'])->find((int)$kode);
        }

        if (!$basePengeluaran) {
            abort(404, 'Data transaksi atau tanda tangan digital pengeluaran BHP tidak ditemukan.');
        }

        $pengeluaranList = PengeluaranBhp::with(['aset', 'pencatat'])
            ->where('kode_pengeluaran', $basePengeluaran->kode_pengeluaran)
            ->get();

        $appSetting = \App\Models\Pengaturan::first();

        return view('verifikasi.ttd-digital', compact('basePengeluaran', 'pengeluaranList', 'appSetting'));
    }

    /**
     * Simpan catatan pengeluaran baru (Mendukung Multi-Barang) + kurangi stok aset.
     */
    public function store(Request $request)
    {
        $this->authorizeAccess();

        // Validasi payload
        $request->validate([
            'tanggal_keluar'   => 'required|date',
            'penerima'         => 'required|string|max:255',
            'jabatan_penerima' => 'nullable|string|max:255',
            'ttd_penerima'     => 'nullable|string',
            'keterangan'       => 'nullable|string',
            // Mendukung array items (multi-barang) atau fallback single item
            'items'            => 'nullable|array|min:1',
            'items.*.aset_id'  => 'required_with:items|exists:aset,id|distinct',
            'items.*.jumlah'   => 'required_with:items|integer|min:1',
            'aset_id'          => 'nullable|exists:aset,id',
            'jumlah'           => 'nullable|integer|min:1',
        ], [
            'items.*.aset_id.distinct' => 'Terdapat barang duplikat pada daftar pilihan barang yang dikeluarkan.',
        ]);

        // Siapkan list items
        $items = $request->items;
        if (empty($items) && $request->filled('aset_id')) {
            $items = [
                [
                    'aset_id' => $request->aset_id,
                    'jumlah'  => $request->jumlah ?? 1,
                ]
            ];
        }

        if (empty($items)) {
            return back()->withErrors([
                'items' => 'Minimal pilih 1 barang habis pakai yang akan dikeluarkan.'
            ]);
        }

        // Cek stok setiap barang terlebih dahulu
        foreach ($items as $item) {
            $aset = Aset::findOrFail($item['aset_id']);
            if ((int)$item['jumlah'] > (int)$aset->jumlah) {
                return back()->withErrors([
                    'items' => "Stok untuk barang '{$aset->nama_aset}' tidak mencukupi. Stok saat ini: {$aset->jumlah} {$aset->satuan}."
                ]);
            }
        }

        DB::transaction(function () use ($request, $items) {
            $kodePengeluaran = PengeluaranBhp::generateKode();
            $noUrut = PengeluaranBhp::nextNoUrut();
            $userId = auth()->id();

            foreach ($items as $item) {
                $aset = Aset::lockForUpdate()->findOrFail($item['aset_id']);
                $qty = (int)$item['jumlah'];

                // Buat catatan pengeluaran per item dengan kode_pengeluaran yang sama
                PengeluaranBhp::create([
                    'no_urut'          => $noUrut,
                    'kode_pengeluaran' => $kodePengeluaran,
                    'tanggal_keluar'   => $request->tanggal_keluar,
                    'aset_id'          => $aset->id,
                    'jumlah'           => $qty,
                    'satuan'           => $aset->satuan ?? 'Pcs',
                    'penerima'         => $request->penerima,
                    'jabatan_penerima' => $request->jabatan_penerima ?: 'Guru / Pegawai Sekolah',
                    'ttd_penerima'     => $request->ttd_penerima ?: null,
                    'keterangan'       => $request->keterangan,
                    'dicatat_oleh'     => $userId,
                ]);

                // Kurangi stok dan perbarui nilai perolehan
                $newJumlah = max(0, (int)$aset->jumlah - $qty);
                $hargaSatuan = $aset->harga_satuan_perolehan ?? $aset->harga_perolehan ?? 0;
                $aset->update([
                    'jumlah'          => $newJumlah,
                    'nilai_perolehan' => $hargaSatuan * $newJumlah,
                ]);
            }
        });

        return back()->with('success', 'Catatan pengeluaran barang habis pakai dan Berita Acara berhasil disimpan.');
    }

    /**
     * Update catatan pengeluaran (penerima, jabatan & keterangan) untuk seluruh item dalam transaksi.
     */
    public function update(Request $request, $id)
    {
        $this->authorizeAccess();
        $request->validate([
            'penerima'         => 'required|string|max:255',
            'jabatan_penerima' => 'nullable|string|max:255',
            'ttd_penerima'     => 'nullable|string',
            'keterangan'       => 'nullable|string',
        ]);

        $pengeluaran = PengeluaranBhp::findOrFail($id);

        if (!in_array(auth()->user()->role, ['admin', 'sarpras', 'waka', 'operator'])) {
            abort(403);
        }

        $updateData = [
            'penerima'         => $request->penerima,
            'jabatan_penerima' => $request->jabatan_penerima ?: 'Guru / Pegawai Sekolah',
            'keterangan'       => $request->keterangan,
        ];

        if ($request->has('ttd_penerima')) {
            $updateData['ttd_penerima'] = $request->ttd_penerima;
        }

        // Perbarui semua item dalam kode_pengeluaran yang sama
        PengeluaranBhp::where('kode_pengeluaran', $pengeluaran->kode_pengeluaran)->update($updateData);

        return back()->with('success', 'Catatan pengeluaran berhasil diperbarui.');
    }

    /**
     * Simpan / Perbarui Tanda Tangan / Paraf Penerima secara langsung.
     */
    public function simpanTtd(Request $request, $id)
    {
        $this->authorizeAccess();
        $request->validate([
            'ttd_penerima' => 'nullable|string',
        ]);

        $pengeluaran = PengeluaranBhp::findOrFail($id);

        if ($request->boolean('only_this_row', false)) {
            $pengeluaran->update([
                'ttd_penerima' => $request->ttd_penerima,
            ]);
        } else {
            // Perbarui semua baris transaksi terkait (berdasarkan kode_pengeluaran atau penerima & tanggal yang sama)
            PengeluaranBhp::where(function ($q) use ($pengeluaran, $request) {
                if ($pengeluaran->kode_pengeluaran) {
                    $q->where('kode_pengeluaran', $pengeluaran->kode_pengeluaran);
                }
                if ($request->boolean('same_recipient_date', true) && $pengeluaran->penerima) {
                    $q->orWhere(function ($sub) use ($pengeluaran) {
                        $sub->where('penerima', $pengeluaran->penerima)
                            ->whereDate('tanggal_keluar', $pengeluaran->tanggal_keluar);
                    });
                }
            })->update([
                'ttd_penerima' => $request->ttd_penerima,
            ]);
        }

        return back()->with('success', 'Paraf penerima berhasil disimpan.');
    }

    /**
     * Hapus catatan pengeluaran + kembalikan stok untuk semua item dalam transaksi ini.
     */
    public function destroy($id)
    {
        $this->authorizeAccess();
        $pengeluaran = PengeluaranBhp::findOrFail($id);

        if (!in_array(auth()->user()->role, ['admin', 'sarpras', 'waka', 'operator'])) {
            abort(403);
        }

        DB::transaction(function () use ($pengeluaran) {
            // Ambil seluruh item dalam kelompok transaksi kode_pengeluaran ini
            $groupItems = PengeluaranBhp::where('kode_pengeluaran', $pengeluaran->kode_pengeluaran)->get();

            foreach ($groupItems as $item) {
                // Kembalikan stok
                $aset = Aset::find($item->aset_id);
                if ($aset) {
                    $newJumlah = (int)$aset->jumlah + (int)$item->jumlah;
                    $hargaSatuan = $aset->harga_satuan_perolehan ?? $aset->harga_perolehan ?? 0;
                    $aset->update([
                        'jumlah'          => $newJumlah,
                        'nilai_perolehan' => $hargaSatuan * $newJumlah,
                    ]);
                }
                $item->delete();
            }
        });

        return back()->with('success', 'Catatan pengeluaran berhasil dihapus dan seluruh stok barang telah dikembalikan.');
    }

    /**
     * Export PDF buku catatan pengeluaran.
     */
    public function exportPdf(Request $request)
    {
        $this->authorizeAccess();
        $tahun = $request->query('tahun', date('Y'));
        $bulan = $request->query('bulan', '');

        $query = PengeluaranBhp::with(['aset', 'pencatat'])
            ->whereYear('tanggal_keluar', $tahun)
            ->orderBy('no_urut', 'asc');

        if ($bulan) {
            $query->whereMonth('tanggal_keluar', $bulan);
        }

        $pengeluaran = $query->get();

        $appSetting = \App\Models\Pengaturan::first();

        $pdf = Pdf::loadView('exports.pengeluaran-bhp-pdf', compact('pengeluaran', 'tahun', 'bulan', 'appSetting'))
            ->setPaper('a4', 'landscape');

        $filename = 'Buku_Catatan_Pengeluaran_BHP';
        if ($bulan) {
            $namaBulan = \Carbon\Carbon::create()->month((int)$bulan)->translatedFormat('F');
            $filename .= "_{$namaBulan}";
        }
        $filename .= "_{$tahun}.pdf";

        return $pdf->download($filename);
    }

    /**
     * Export Excel buku catatan pengeluaran.
     */
    public function exportExcel(Request $request)
    {
        $this->authorizeAccess();
        $tahun = $request->query('tahun', date('Y'));
        $bulan = $request->query('bulan', '');

        $filename = 'Buku_Catatan_Pengeluaran_BHP';
        if ($bulan) {
            $namaBulan = \Carbon\Carbon::create()->month((int)$bulan)->translatedFormat('F');
            $filename .= "_{$namaBulan}";
        }
        $filename .= "_{$tahun}.xlsx";

        return Excel::download(new PengeluaranBhpExport($tahun, $bulan), $filename);
    }
}
