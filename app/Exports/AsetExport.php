<?php

namespace App\Exports;

use App\Models\Aset;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class AsetExport implements FromView, ShouldAutoSize, WithTitle, WithColumnFormatting
{
    protected $request;
    protected bool $isHabisPakai = false;

    public function __construct($request = null)
    {
        $this->request = $request;
        $jenis = $request ? $request->query('jenis') : null;
        $this->isHabisPakai = ($jenis === 'habis-pakai' || $jenis === 'Barang Habis Pakai');
    }

    public function title(): string
    {
        return $this->isHabisPakai ? 'Barang Habis Pakai' : 'Buku Induk Aset Modal (KIB)';
    }

    public function view(): View
    {
        $query = Aset::with(['programKeahlian', 'ruangan'])
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', '!=', 'dihapus');
            });

        if ($this->isHabisPakai) {
            $query->where('jenis_aset', 'Barang Habis Pakai');
        } else {
            $query->where('jenis_aset', 'Modal')->orWhereNull('jenis_aset');
        }

        if ($this->request) {
            $user = auth()->user();
            if ($user && $user->role === 'kaprog' && $user->program_keahlian_id) {
                $query->where('program_keahlian_id', $user->program_keahlian_id);
            }

            if ($this->request->filled('kategori')) {
                $query->where('kategori', $this->request->query('kategori'));
            }

            if ($this->request->filled('ruangan_id')) {
                $query->where('ruangan_id', $this->request->query('ruangan_id'));
            }

            if ($this->request->filled('tahun')) {
                $query->where('tahun_pengadaan', $this->request->query('tahun'));
            }

            if ($this->request->filled('kondisi')) {
                $kondisi = $this->request->query('kondisi');
                $query->where(function ($q) use ($kondisi) {
                    $q->where('kondisi_barang', $kondisi)
                      ->orWhere('kondisi', $kondisi);
                });
            }

            if ($this->request->filled('search')) {
                $search = $this->request->query('search');
                $query->where(function ($q) use ($search) {
                    $q->where('nama_aset', 'like', "%{$search}%")
                      ->orWhere('kode_aset', 'like', "%{$search}%")
                      ->orWhere('kode_barang', 'like', "%{$search}%")
                      ->orWhere('merek_tipe', 'like', "%{$search}%");
                });
            }
        }

        $assets = $query->orderBy('id', 'desc')->get();

        if (!$this->isHabisPakai && $this->request && $this->request->query('tampilan') === 'nama') {
            $assets = $assets->groupBy(function ($item) {
                return $item->nama_aset;
            })->map(function ($items) {
                $first = clone $items->first();
                $first->is_grouped = true;
                $first->jumlah_unit = $items->count();
                $first->total_nilai_perolehan = $items->sum('nilai_perolehan');
                
                $tahuns = $items->pluck('tahun_pengadaan')->filter()->unique()->sort()->values();
                $first->tahun_pengadaan = $tahuns->count() > 1 ? $tahuns->first() . ' - ' . $tahuns->last() : ($tahuns->first() ?: '-');
                
                $sumbers = $items->pluck('sumber_dana')->filter()->unique()->values();
                $first->sumber_dana = $sumbers->count() > 1 ? 'Bervariasi' : ($sumbers->first() ?: '-');
                
                $ruangans = $items->pluck('ruangan.nama_ruangan')->filter()->unique()->values();
                $first->nama_ruangan_display = $ruangans->count() > 1 ? 'Bervariasi' : ($ruangans->first() ?: '-');
                
                $kondisis = $items->pluck('kondisi_barang')->filter()->unique()->values();
                $first->kondisi_barang = $kondisis->count() > 1 ? 'Bervariasi' : ($kondisis->first() ?: '-');
                
                $regs = $items->pluck('nomor_register')->filter()->sort()->values();
                $first->nomor_register = $regs->count() > 1 ? $regs->first() . ' - ' . $regs->last() : ($regs->first() ?: '-');
                // Kode barang mengidentifikasikan 1 nama aset, jangan ditimpa dengan '-'
                $first->kode_aset = $first->kode_barang ? ($first->kode_barang . ' (' . $first->nomor_register . ')') : '-';
                $first->ba = '-';
                $first->tanggal_perolehan = null;
                $first->qr_code = '-';
                return $first;
            })->values();
        }

        return view('exports.aset-excel', [
            'assets'       => $assets,
            'isHabisPakai' => $this->isHabisPakai,
        ]);
    }

    public function columnFormats(): array
    {
        return [
            'H' => '#,##0', // Format Nilai Perolehan
        ];
    }
}
