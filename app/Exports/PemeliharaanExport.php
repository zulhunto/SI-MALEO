<?php

namespace App\Exports;

use App\Models\Pemeliharaan;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;

class PemeliharaanExport implements FromView, ShouldAutoSize, WithTitle, WithColumnFormatting
{
    protected $request;

    public function __construct($request = null)
    {
        $this->request = $request;
    }

    public function title(): string
    {
        return 'Laporan Pemeliharaan Aset';
    }

    public function view(): View
    {
        $query = Pemeliharaan::with(['aset', 'ruangan', 'petugas']);

        if ($this->request) {
            if ($this->request->filled('status')) {
                $query->where('status', $this->request->query('status'));
            }
            if ($this->request->filled('jenis')) {
                $query->where('jenis_pemeliharaan', $this->request->query('jenis'));
            }
            if ($this->request->filled('search')) {
                $s = $this->request->query('search');
                $query->where(function ($q) use ($s) {
                    $q->whereHas('aset', function ($sub) use ($s) {
                        $sub->where('nama_aset', 'like', "%{$s}%")
                            ->orWhere('kode_aset', 'like', "%{$s}%");
                    })->orWhereHas('ruangan', function ($sub) use ($s) {
                        $sub->where('nama_ruangan', 'like', "%{$s}%")
                            ->orWhere('kode_ruangan', 'like', "%{$s}%");
                    });
                });
            }
        }

        $pemeliharaan = $query->orderBy('tanggal_mulai', 'desc')->get();

        return view('exports.pemeliharaan-excel', [
            'pemeliharaan' => $pemeliharaan
        ]);
    }

    public function columnFormats(): array
    {
        return [
            'H' => '#,##0', // Format Biaya Pemeliharaan
        ];
    }
}
