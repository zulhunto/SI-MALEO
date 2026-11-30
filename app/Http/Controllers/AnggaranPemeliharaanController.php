<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AnggaranPemeliharaan;
use App\Models\AnggaranPemeliharaanDetail;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\AnggaranPemeliharaanExport;

class AnggaranPemeliharaanController extends Controller
{
    public function index(Request $request)
    {
        $role = auth()->user()->role;
        $tahun = $request->query('tahun', date('Y'));
        
        $query = AnggaranPemeliharaan::with('details')->where('tahun', $tahun);
        
        if ($role === 'operator') {
            $query->where('created_by', auth()->id());
        }

        $data = $query->orderBy('created_at', 'desc')->get()->map(function ($item) {
            $totalAnggaran = $item->details->sum('anggaran');
            $totalTerpakai = $item->details->sum('anggaran_terpakai');
            return [
                'id' => $item->id,
                'tahun' => $item->tahun,
                'jenis_kegiatan' => $item->jenis_kegiatan === 'Lainnya' ? $item->nama_kegiatan_lainnya : $item->jenis_kegiatan,
                'total_anggaran' => $totalAnggaran,
                'total_terpakai' => $totalTerpakai,
                'total_belum_terpakai' => $totalAnggaran - $totalTerpakai,
                'details' => $item->details
            ];
        });

        $grandTotalAnggaran = $data->sum('total_anggaran');
        $grandTotalTerpakai = $data->sum('total_terpakai');
        $grandTotalBelumTerpakai = $data->sum('total_belum_terpakai');

        if ($role === 'waka') {
            return Inertia::render('Waka/AnggaranPemeliharaan/Index', compact('data', 'tahun', 'grandTotalAnggaran', 'grandTotalTerpakai', 'grandTotalBelumTerpakai'));
        }

        return Inertia::render('Operator/AnggaranPemeliharaan/Index', compact('data', 'tahun', 'grandTotalAnggaran', 'grandTotalTerpakai', 'grandTotalBelumTerpakai'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'tahun' => 'required|integer',
            'jenis_kegiatan' => 'required|string',
            'nama_kegiatan_lainnya' => 'nullable|string|required_if:jenis_kegiatan,Lainnya',
            'details' => 'required|array|min:1',
            'details.*.detail_kegiatan' => 'required|string',
            'details.*.anggaran' => 'required|numeric|min:0',
            'details.*.anggaran_terpakai' => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($request) {
            $anggaran = AnggaranPemeliharaan::create([
                'tahun' => $request->tahun,
                'jenis_kegiatan' => $request->jenis_kegiatan,
                'nama_kegiatan_lainnya' => $request->jenis_kegiatan === 'Lainnya' ? $request->nama_kegiatan_lainnya : null,
                'created_by' => auth()->id(),
            ]);

            foreach ($request->details as $detail) {
                AnggaranPemeliharaanDetail::create([
                    'anggaran_pemeliharaan_id' => $anggaran->id,
                    'detail_kegiatan' => $detail['detail_kegiatan'],
                    'anggaran' => $detail['anggaran'],
                    'anggaran_terpakai' => $detail['anggaran_terpakai'] ?? 0,
                ]);
            }
        });

        return back()->with('success', 'Anggaran pemeliharaan berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'tahun' => 'required|integer',
            'jenis_kegiatan' => 'required|string',
            'nama_kegiatan_lainnya' => 'nullable|string|required_if:jenis_kegiatan,Lainnya',
            'details' => 'required|array|min:1',
            'details.*.detail_kegiatan' => 'required|string',
            'details.*.anggaran' => 'required|numeric|min:0',
            'details.*.anggaran_terpakai' => 'nullable|numeric|min:0',
        ]);

        $anggaran = AnggaranPemeliharaan::findOrFail($id);

        if (auth()->user()->role === 'operator' && $anggaran->created_by !== auth()->id()) {
            abort(403);
        }

        DB::transaction(function () use ($request, $anggaran) {
            $anggaran->update([
                'tahun' => $request->tahun,
                'jenis_kegiatan' => $request->jenis_kegiatan,
                'nama_kegiatan_lainnya' => $request->jenis_kegiatan === 'Lainnya' ? $request->nama_kegiatan_lainnya : null,
            ]);

            $anggaran->details()->delete();

            foreach ($request->details as $detail) {
                AnggaranPemeliharaanDetail::create([
                    'anggaran_pemeliharaan_id' => $anggaran->id,
                    'detail_kegiatan' => $detail['detail_kegiatan'],
                    'anggaran' => $detail['anggaran'],
                    'anggaran_terpakai' => $detail['anggaran_terpakai'] ?? 0,
                ]);
            }
        });

        return back()->with('success', 'Anggaran pemeliharaan berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $anggaran = AnggaranPemeliharaan::findOrFail($id);

        if (auth()->user()->role === 'operator' && $anggaran->created_by !== auth()->id()) {
            abort(403);
        }

        $anggaran->delete();

        return back()->with('success', 'Anggaran pemeliharaan berhasil dihapus.');
    }

    public function exportPdf(Request $request)
    {
        $role = auth()->user()->role;
        $tahun = $request->query('tahun', date('Y'));
        $query = AnggaranPemeliharaan::with('details')->where('tahun', $tahun);
        
        if ($role === 'operator') {
            $query->where('created_by', auth()->id());
        }

        $data = $query->orderBy('created_at', 'desc')->get();

        $pdf = Pdf::loadView('exports.anggaran-pemeliharaan-pdf', compact('data', 'tahun'));
        return $pdf->download("Anggaran_Pemeliharaan_Tahun_{$tahun}.pdf");
    }

    public function exportExcel(Request $request)
    {
        $role = auth()->user()->role;
        $tahun = $request->query('tahun', date('Y'));
        $userId = $role === 'operator' ? auth()->id() : null;

        return Excel::download(new AnggaranPemeliharaanExport($tahun, $userId), "Anggaran_Pemeliharaan_Tahun_{$tahun}.xlsx");
    }
}
