<?php

namespace App\Exports;

use App\Models\PengeluaranBhp;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;

class PengeluaranBhpExport implements FromView, ShouldAutoSize, WithTitle
{
    protected $tahun;
    protected $bulan;

    public function __construct($tahun = null, $bulan = null)
    {
        $this->tahun = $tahun ?: date('Y');
        $this->bulan = $bulan ?: '';
    }

    public function title(): string
    {
        return 'Pengeluaran BHP ' . $this->tahun;
    }

    public function view(): View
    {
        $query = PengeluaranBhp::with(['aset', 'pencatat'])
            ->whereYear('tanggal_keluar', $this->tahun)
            ->orderBy('no_urut', 'asc');

        if ($this->bulan) {
            $query->whereMonth('tanggal_keluar', $this->bulan);
        }

        $pengeluaran = $query->get();

        return view('exports.pengeluaran-bhp-excel', [
            'pengeluaran' => $pengeluaran,
            'tahun'       => $this->tahun,
            'bulan'       => $this->bulan,
        ]);
    }
}
