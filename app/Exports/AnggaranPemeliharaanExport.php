<?php

namespace App\Exports;

use App\Models\AnggaranPemeliharaan;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;

class AnggaranPemeliharaanExport implements FromView, ShouldAutoSize, WithTitle
{
    protected $tahun;
    protected $userId;

    public function __construct($tahun, $userId = null)
    {
        $this->tahun = $tahun;
        $this->userId = $userId;
    }

    public function title(): string
    {
        return 'Anggaran Pemeliharaan ' . $this->tahun;
    }

    public function view(): View
    {
        $query = AnggaranPemeliharaan::with('details')
            ->where('tahun', $this->tahun);

        if ($this->userId) {
            $query->where('created_by', $this->userId);
        }

        $data = $query->orderBy('created_at', 'desc')->get();

        return view('exports.anggaran-pemeliharaan-excel', [
            'data'  => $data,
            'tahun' => $this->tahun,
        ]);
    }
}
