<?php

namespace App\Exports;

use App\Models\PenerimaanBhp;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;

class PenerimaanBhpExport implements FromView, ShouldAutoSize, WithTitle
{
    protected array $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function title(): string
    {
        $tahun = $this->filters['tahun'] ?? date('Y');
        return 'Laporan Rekap BHP ' . $tahun;
    }

    public function view(): View
    {
        $tahun      = $this->filters['tahun'] ?? '';
        $bulan      = $this->filters['bulan'] ?? '';
        $search     = $this->filters['search'] ?? '';
        $kategori   = $this->filters['kategori'] ?? '';
        $sumberDana = $this->filters['sumber_dana'] ?? '';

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

        $rekapBarang = $data->groupBy('aset_id')->map(function ($items, $asetId) {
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
                'total_kemasan'         => $items->sum('jumlah_kemasan'),
                'total_nilai'           => $items->sum('total_nilai'),
                'stok_sekarang'         => $aset?->jumlah ?? 0,
            ];
        })->values()->sortBy('nama_barang')->values();

        return view('exports.penerimaan-bhp-excel', [
            'rekapBarang' => $rekapBarang,
            'tahun'       => $tahun,
            'bulan'       => $bulan,
        ]);
    }
}
