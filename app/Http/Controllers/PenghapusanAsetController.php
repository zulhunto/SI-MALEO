<?php

namespace App\Http\Controllers;

use App\Models\PenghapusanAset;
use App\Models\Aset;
use App\Models\User;
use App\Services\NotifikasiService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Services\QrCodeService;
use Carbon\Carbon;

class PenghapusanAsetController extends Controller
{
    /**
     * Tampilan utama Modul Penghapusan Aset untuk Waka Sarpras.
     */
    public function indexWaka()
    {
        $penghapusan = PenghapusanAset::with(['aset.ruangan', 'waka', 'user'])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($item) {
                return [
                    'id'                  => $item->id,
                    'aset_id'             => $item->aset_id,
                    'aset_nama'           => $item->aset->nama_aset ?? '-',
                    'aset_kode'           => $item->aset->kode_aset ?? '-',
                    'aset_kategori'       => $item->aset->kategori ?? '-',
                    'aset_kondisi'        => $item->aset->kondisi ?? $item->aset->kondisi_barang ?? '-',
                    'aset_lokasi'         => $item->aset->ruangan->nama_ruangan ?? 'Tidak ada',
                    'aset_nilai'          => (float)($item->aset?->nilai_perolehan ?: ($item->aset?->harga_satuan_perolehan ?: ($item->aset?->harga_perolehan ?: 0))),
                    'alasan'              => $item->alasan,
                    'status'              => $item->status, // 'disetujui', 'ditolak', 'menunggu'
                    'tanggal_pengajuan'   => $item->tanggal_pengajuan,
                    'tanggal_persetujuan' => $item->tanggal_persetujuan,
                    'keterangan_waka'     => $item->keterangan_waka,
                    'diajukan_oleh'       => $item->user->name ?? '-',
                    'diproses_oleh'       => $item->waka->name ?? '-',
                    'sumber'              => 'Tindak Lanjut Inventaris Modal',
                ];
            });

        // Aset yang kondisinya Rusak Berat (kandidat penghapusan) dan belum dihapus
        $kandidatAset = Aset::with('ruangan')
            ->whereIn('kondisi', ['rusak_berat', 'Rusak Berat'])
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', '!=', 'dihapus');
            })
            ->whereDoesntHave('penghapusanAsets', function ($query) {
                $query->whereIn('status', ['menunggu', 'disetujui']);
            })
            ->get()
            ->map(function ($item) {
                return [
                    'id'        => $item->id,
                    'nama_aset' => $item->nama_aset,
                    'kode_aset' => $item->kode_aset,
                    'kategori'  => $item->kategori,
                    'kondisi'   => $item->kondisi ?? 'Rusak Berat',
                    'lokasi'    => $item->ruangan->nama_ruangan ?? 'Tidak ada',
                    'nilai'     => (float)($item->nilai_perolehan ?: ($item->harga_satuan_perolehan ?: ($item->harga_perolehan ?: 0))),
                    'sumber'    => 'Kondisi Rusak Berat',
                ];
            });

        return Inertia::render('Waka/Penghapusan/Index', [
            'penghapusan'  => $penghapusan,
            'kandidatAset' => $kandidatAset,
        ]);
    }

    /**
     * Menyimpan/Memproses penghapusan aset langsung oleh Waka.
     */
    public function store(Request $request)
    {
        $request->validate([
            'aset_id' => 'required|exists:aset,id',
            'alasan' => 'required|string',
        ]);

        $aset = Aset::findOrFail($request->aset_id);

        $penghapusan = PenghapusanAset::create([
            'aset_id' => $aset->id,
            'user_id' => Auth::id(), // Waka yang mengajukan & menyetujui sekaligus
            'alasan' => $request->alasan,
            'status' => 'disetujui',
            'waka_id' => Auth::id(),
            'keterangan_waka' => 'Penghapusan diproses langsung oleh Waka Sarpras.',
            'tanggal_pengajuan' => now()->format('Y-m-d'),
            'tanggal_persetujuan' => now()->format('Y-m-d'),
        ]);

        // Ubah status aset menjadi 'dihapus'
        $aset->update([
            'status' => 'dihapus',
        ]);

        return redirect()->back()->with('message', 'Aset berhasil dihapus dan diarsipkan.');
    }

    /**
     * Operator / Admin / Waka mengajukan penghapusan dari halaman Inventaris
     */
    public function ajukan(Request $request)
    {
        $request->validate([
            'aset_id' => 'required|exists:aset,id',
            'alasan'  => 'required|string',
        ]);

        $aset = Aset::findOrFail($request->aset_id);

        $user = Auth::user();
        if ($user && $user->role === 'waka') {
            abort(403, 'Waka Sarpras hanya memiliki hak akses melihat data inventaris (Read-Only).');
        }
        if ($user && $user->role === 'operator') {
            if (!$user->canAccessMenu('inventaris_modal_kelola')) {
                abort(403, 'Tipe operator Anda hanya memiliki hak akses melihat data (Read-Only) dan tidak dapat mengajukan penghapusan aset.');
            }
        }

        // Cek apakah aset sudah ada dalam antrean kandidat
        $existing = PenghapusanAset::where('aset_id', $aset->id)
            ->where('status', 'menunggu')
            ->first();

        if ($existing) {
            return redirect()->back()->with('error', 'Aset ini sudah diajukan dan sedang dalam antrean kandidat penghapusan.');
        }

        $penghapusan = PenghapusanAset::create([
            'aset_id'           => $aset->id,
            'user_id'           => $user->id,
            'alasan'            => $request->alasan,
            'status'            => 'menunggu', // Masuk ke kandidat penghapusan
            'waka_id'           => null,
            'keterangan_waka'   => null,
            'tanggal_pengajuan' => now()->format('Y-m-d'),
        ]);

        // Notifikasi ke Waka
        $wakaIds = User::where('role', 'waka')->pluck('id')->toArray();
        NotifikasiService::kirimMassal(
            $wakaIds,
            'Kandidat Penghapusan Baru',
            "{$user->name} mengajukan aset {$aset->nama_aset} sebagai kandidat penghapusan.",
            '/waka/penghapusan-aset',
            'warning'
        );

        return redirect()->back()->with('message', 'Aset berhasil dimasukkan ke daftar kandidat penghapusan aset.');
    }

    /**
     * Waka menyetujui pengajuan penghapusan
     */
    public function approve(Request $request, $id)
    {
        $penghapusan = PenghapusanAset::findOrFail($id);
        
        $penghapusan->update([
            'status' => 'disetujui',
            'waka_id' => Auth::id(),
            'keterangan_waka' => $request->keterangan ?? 'Disetujui',
            'tanggal_persetujuan' => now()->format('Y-m-d'),
        ]);

        $penghapusan->aset->update(['status' => 'dihapus']);

        NotifikasiService::kirim(
            $penghapusan->user_id,
            'Penghapusan Disetujui',
            "Pengajuan penghapusan aset {$penghapusan->aset->nama_aset} telah disetujui.",
            '/inventaris',
            'success'
        );

        return redirect()->back()->with('message', 'Pengajuan penghapusan disetujui.');
    }

    /**
     * Waka menolak pengajuan penghapusan
     */
    public function reject(Request $request, $id)
    {
        $penghapusan = PenghapusanAset::findOrFail($id);
        
        $penghapusan->update([
            'status' => 'ditolak',
            'waka_id' => Auth::id(),
            'keterangan_waka' => $request->keterangan ?? 'Ditolak',
            'tanggal_persetujuan' => now()->format('Y-m-d'),
        ]);

        NotifikasiService::kirim(
            $penghapusan->user_id,
            'Penghapusan Ditolak',
            "Pengajuan penghapusan aset {$penghapusan->aset->nama_aset} ditolak oleh Waka.",
            '/inventaris',
            'danger'
        );

        return redirect()->back()->with('message', 'Pengajuan penghapusan ditolak.');
    }

    /**
     * Export PDF Laporan Arsip Penghapusan
     */
    public function exportPdf()
    {
        $arsip = PenghapusanAset::with(['aset.ruangan', 'waka', 'user'])
            ->where('status', 'disetujui')
            ->orderBy('tanggal_persetujuan', 'desc')
            ->get();

        $totalNilai = $arsip->sum(function ($item) {
            $aset = $item->aset;
            return (float) ($aset?->nilai_perolehan ?: ($aset?->harga_satuan_perolehan ?: ($aset?->harga_perolehan ?: 0)));
        });

        $pdf = Pdf::loadView('pdf.arsip-penghapusan', [
            'arsip' => $arsip,
            'totalNilai' => $totalNilai,
            'tanggal' => now()->translatedFormat('d F Y')
        ])->setPaper('a4', 'landscape');

        $filename = 'Laporan-Arsip-Penghapusan-Aset-' . now()->format('Ymd_His') . '.pdf';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, post-check=0, pre-check=0',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    /**
     * Unduh berkas Berita Acara / Surat Penetapan Penghapusan Aset per-item (BAST).
     */
    public function exportBastPdf($id)
    {
        $penghapusan = PenghapusanAset::with(['aset.ruangan', 'waka', 'user'])->findOrFail($id);

        $date = $penghapusan->tanggal_persetujuan ? Carbon::parse($penghapusan->tanggal_persetujuan)->locale('id') : Carbon::now()->locale('id');
        $nomor = 'BA-HPS/' . date('Y') . '/' . str_pad($penghapusan->id, 3, '0', STR_PAD_LEFT);
        $nilaiAset = (float) ($penghapusan->aset?->nilai_perolehan ?: ($penghapusan->aset?->harga_satuan_perolehan ?: ($penghapusan->aset?->harga_perolehan ?: 0)));
        $nilaiFormatted = $nilaiAset > 0 ? 'Rp ' . number_format($nilaiAset, 0, ',', '.') : '-';

        $doc = [
            'id'                  => 'hapus-' . $penghapusan->id,
            'tipe'                => 'penghapusan',
            'tipeLabel'           => 'Penghapusan Aset Rusak',
            'nomor'               => $nomor,
            'tanggal'             => $date->translatedFormat('d F Y'),
            'hari_tanggal'        => $date->translatedFormat('l, d F Y'),
            'judul'               => 'BERITA ACARA PEMERIKSAAN & PENGHAPUSAN ASET',
            'kategori_badge'      => 'Penetapan Penghapusan Aset',
            'ttd_waka_uri'        => QrCodeService::generateWakaQrDataUri('berita-acara', $nomor),
            'alasan'              => $penghapusan->alasan ?: 'Kondisi fisik rusak berat dan tidak ekonomis lagi untuk diperbaiki',
            'pihak_penyerah'      => [
                'label'    => 'Verifikator Lapangan',
                'sig_role' => 'Verifikator Lapangan,',
                'sig_sub'  => 'Pengurus Barang Inventaris',
                'nama'     => $penghapusan->user->name ?? 'Petugas Pengurus Barang',
                'nip'      => '-',
                'jabatan'  => 'Pengurus Barang Inventaris',
                'unit'     => 'SMK Negeri 1 Gorontalo',
            ],
            'pihak_penerima'      => [
                'label'    => 'Ketua Tim Pemeriksa',
                'sig_role' => 'Ketua Tim Pemeriksa,',
                'sig_sub'  => 'Waka Sarana & Prasarana',
                'nama'     => 'Sendy Trias Nugraha, S.Kom',
                'nip'      => '198301042015021001',
                'jabatan'  => 'Wakil Kepala Sekolah Bidang Sarana & Prasarana',
                'unit'     => 'Bagian Sarpras SMKN 1 Gorontalo',
            ],
            'mengesahkan'         => [
                'sig_role' => 'Menyetujui & Mengesahkan,',
                'sig_sub'  => 'Kepala SMK Negeri 1 Gorontalo',
                'nama'     => 'Kepala SMK Negeri 1 Gorontalo',
                'nip'      => '-',
                'jabatan'  => 'Kepala Sekolah',
            ],
            'pernyataan'          => 'Berdasarkan hasil pemeriksaan fisik lapangan, barang inventaris di atas dinyatakan rusak berat dan tidak ekonomis untuk diperbaiki. Berita acara ini diterbitkan sebagai dasar penetapan penghapusan aset dari Buku Induk Inventaris Sekolah sesuai ketentuan pengelolaan aset daerah.',
            'items'               => [
                [
                    'no'              => 1,
                    'kode'            => $penghapusan->aset->kode_aset ?? $penghapusan->aset->kode_barang ?? '-',
                    'nama'            => $penghapusan->aset->nama_aset ?? '(Aset Dihapus)',
                    'spesifikasi'     => $penghapusan->aset->spesifikasi ?? ($penghapusan->aset->merek_tipe ?? '-'),
                    'tahun_pengadaan' => $penghapusan->aset->tahun_pengadaan ?? '-',
                    'kondisi'         => 'Rusak Berat (Afkir)',
                    'nilai_perolehan' => $nilaiFormatted,
                    'alasan'          => $penghapusan->alasan ?: 'Rusak Berat / Tidak Ekonomis Diperbaiki',
                ]
            ],
        ];

        $pdf = Pdf::loadView('exports.berita-acara-pdf', compact('doc'))
            ->setPaper('a4', 'portrait');

        $cleanNomor = preg_replace('/[^A-Za-z0-9_\-]/', '_', $nomor);
        $filename = 'Berita-Acara-Penghapusan-' . $cleanNomor . '.pdf';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, post-check=0, pre-check=0',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }
}
