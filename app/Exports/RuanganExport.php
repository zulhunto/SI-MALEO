<?php

namespace App\Exports;

use App\Models\Ruangan;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;

class RuanganExport implements FromView, ShouldAutoSize, WithTitle
{
    protected $request;

    public function __construct($request = null)
    {
        $this->request = $request;
    }

    public function title(): string
    {
        return 'Laporan Data Ruangan';
    }

    public function view(): View
    {
        $query = Ruangan::with(['programKeahlian'])->withCount('asets');

        if ($this->request) {
            if ($this->request->filled('jenis')) {
                $query->where('jenis', $this->request->query('jenis'));
            }
            if ($this->request->filled('status')) {
                $status = $this->request->query('status');
                $dbStatus = $status === 'Tersedia' ? 'aktif' : 'nonaktif';
                $query->where('status', $dbStatus);
            }
            if ($this->request->filled('search')) {
                $s = $this->request->query('search');
                $query->where(function ($q) use ($s) {
                    $q->where('nama_ruangan', 'like', "%{$s}%")
                      ->orWhere('kode_ruangan', 'like', "%{$s}%")
                      ->orWhere('lantai', 'like', "%{$s}%");
                });
            }
        }

        $ruangans = $query->orderBy('nama_ruangan')->get();

        return view('exports.ruangan-excel', [
            'ruangans' => $ruangans
        ]);
    }
}
