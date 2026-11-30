<?php

namespace App\Exports;

use App\Exports\Sheets\AsetTemplateDataSheet;
use App\Exports\Sheets\AsetTemplateGuideSheet;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class AsetTemplateExport implements WithMultipleSheets, Export
{
    use Exportable;

    protected $type;

    public function __construct($type = 'modal')
    {
        $this->type = $type;
    }

    /**
     * Daftarkan sheet untuk template excel:
     * 1. Data Inventaris (Sheet utama pengisian import)
     * 2. Petunjuk & Referensi Form (Sheet panduan lengkap pengisian)
     */
    public function sheets(): array
    {
        return [
            new AsetTemplateDataSheet($this->type),
            new AsetTemplateGuideSheet($this->type),
        ];
    }
}
