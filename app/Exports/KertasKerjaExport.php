<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class KertasKerjaExport implements FromView, ShouldAutoSize
{
    protected $periode;
    protected $programs;
    protected string $unitName;

    public function __construct($periode, $programs, string $unitName = 'SMK NEGERI 1 GORONTALO')
    {
        $this->periode  = $periode;
        $this->programs = $programs;
        $this->unitName = $unitName;
    }

    public function view(): View
    {
        return view('exports.kertas-kerja-excel', [
            'periode'  => $this->periode,
            'programs' => $this->programs,
            'unitName' => $this->unitName,
        ]);
    }
}
