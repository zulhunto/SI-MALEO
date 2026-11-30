<?php

namespace App\Http\Controllers;

use App\Exports\KertasKerjaExport;
use App\Models\RkaItem;
use App\Models\RkaPeriode;
use App\Models\RkaProgram;
use App\Models\RkaSubmission;
use App\Models\User;
use App\Services\NotifikasiService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class OperatorRkaController extends Controller
{
    /**
     * Tampilkan daftar periode RKA untuk operator.
     */
    public function index()
    {
        $periodes = RkaPeriode::with(['submissions' => function ($q) {
            $q->where('status', 'selesai')->with(['programs.items' => function ($q) {
                $q->whereIn('keputusan', ['disetujui', 'disetujui_dengan_catatan']);
            }]);
        }])
        ->orderBy('tahun_anggaran', 'desc')
        ->get()
        ->map(function ($p) {
            $submissions = $p->submissions;
            $totalSubmissions = $submissions->count();
            $finalizedCount = $submissions->whereNotNull('finalisasi_operator_at')->count();
            $approvedItems = $submissions->flatMap->programs->flatMap->items;

            return [
                'id'                     => $p->id,
                'nama_periode'           => $p->nama_periode,
                'tahun_anggaran'         => $p->tahun_anggaran,
                'tanggal_selesai'        => $p->tanggal_selesai?->format('d M Y'),
                'total_pengajuan'        => $totalSubmissions,
                'total_finalized'        => $finalizedCount,
                'total_item'             => $approvedItems->count(),
                'total_anggaran'         => (float) $approvedItems->sum('total_harga'),
                'anggaran_jumlah'        => (float) $approvedItems->sum('anggaran_jumlah'),
                'is_finalized'           => $totalSubmissions > 0 && $finalizedCount === $totalSubmissions,
                'status_finalisasi'      => $totalSubmissions === 0 ? 'kosong' : ($finalizedCount === $totalSubmissions ? 'selesai' : ($finalizedCount > 0 ? 'sebagian' : 'draf')),
            ];
        });

        return Inertia::render('Operator/Rka/Index', [
            'periodes' => $periodes,
        ]);
    }

    /**
     * Tampilkan daftar unit pengaju pada periode tertentu.
     */
    public function unitList($id)
    {
        $periode = RkaPeriode::findOrFail($id);

        $submissions = RkaSubmission::with([
            'user',
            'programKeahlian',
            'operatorFinalizer',
            'programs.items' => function ($q) {
                $q->whereIn('keputusan', ['disetujui', 'disetujui_dengan_catatan']);
            }
        ])
        ->where('periode_id', $periode->id)
        ->where('status', 'selesai')
        ->orderBy('id', 'asc')
        ->get()
        ->map(function ($sub) {
            $approvedItems = $sub->programs->flatMap->items;
            $totalWaka = (float) $approvedItems->sum('total_harga');
            $totalArkas = (float) $approvedItems->sum('anggaran_jumlah');
            $barangJasa = (float) $approvedItems->sum('anggaran_barang_jasa');
            $modal = (float) $approvedItems->sum('anggaran_modal');
            $isFinalized = !is_null($sub->finalisasi_operator_at);

            return [
                'id'                     => $sub->id,
                'periode_id'             => $sub->periode_id,
                'unit_name'              => $sub->unit_name,
                'pengaju_nama'           => $sub->user?->name ?? 'Pengusul',
                'pengaju_nip'            => $sub->user?->nip,
                'pengaju_role'           => $sub->user?->role,
                'tanggal_selesai'        => $sub->tanggal_selesai?->format('d M Y H:i'),
                'total_program'          => $sub->programs->count(),
                'total_item'             => $approvedItems->count(),
                'total_usulan_waka'      => $totalWaka,
                'total_alokasi_arkas'    => $totalArkas,
                'anggaran_barang_jasa'   => $barangJasa,
                'anggaran_modal'         => $modal,
                'is_finalized'           => $isFinalized,
                'finalisasi_operator_at' => $sub->finalisasi_operator_at?->format('d M Y H:i'),
                'operator_nama'          => $sub->operatorFinalizer?->name,
                'catatan_operator'       => $sub->catatan_operator,
            ];
        });

        $stats = [
            'total_unit'          => $submissions->count(),
            'total_finalized'     => $submissions->where('is_finalized', true)->count(),
            'total_pending'       => $submissions->where('is_finalized', false)->count(),
            'total_usulan_waka'   => (float) $submissions->sum('total_usulan_waka'),
            'total_alokasi_arkas' => (float) $submissions->sum('total_alokasi_arkas'),
        ];

        return Inertia::render('Operator/Rka/UnitList', [
            'periode'     => [
                'id'             => $periode->id,
                'nama_periode'   => $periode->nama_periode,
                'tahun_anggaran' => $periode->tahun_anggaran,
            ],
            'submissions' => $submissions,
            'stats'       => $stats,
        ]);
    }

    /**
     * Halaman Kertas Kerja (Form Operator per unit pengaju).
     */
    public function kertasKerja($id)
    {
        $submission = RkaSubmission::with([
            'periode',
            'user',
            'programKeahlian',
            'operatorFinalizer',
            'programs' => function ($q) {
                $q->orderBy('urutan')->with(['items' => function ($q) {
                    $q->whereIn('keputusan', ['disetujui', 'disetujui_dengan_catatan'])->orderBy('id');
                }]);
            }
        ])->findOrFail($id);

        $submissionData = [
            'id'                     => $submission->id,
            'periode_id'             => $submission->periode_id,
            'tahun_anggaran'         => $submission->tahun_anggaran,
            'nama_periode'           => $submission->periode?->nama_periode,
            'unit_name'              => $submission->unit_name,
            'pengaju_nama'           => $submission->user?->name ?? 'Pengusul',
            'pengaju_nip'            => $submission->user?->nip,
            'is_finalized'           => !is_null($submission->finalisasi_operator_at),
            'finalisasi_operator_at' => $submission->finalisasi_operator_at?->format('d M Y H:i'),
            'operator_nama'          => $submission->operatorFinalizer?->name,
            'catatan_operator'       => $submission->catatan_operator,
            'catatan_waka'           => $submission->catatan_waka,
            'programs'               => $submission->programs,
        ];

        return Inertia::render('Operator/Rka/KertasKerja', [
            'submission' => $submissionData,
            'unitName'   => $submission->unit_name,
        ]);
    }

    /**
     * Finalisasi Kertas Kerja RKA per unit pengaju oleh Operator ARKAS.
     */
    public function finalisasi(Request $request, $id)
    {
        $submission = RkaSubmission::with(['periode', 'user', 'programs.items'])->findOrFail($id);

        $validated = $request->validate([
            'catatan_operator'    => 'nullable|string|max:1000',
            'programs'            => 'nullable|array',
            'programs.*.id'       => 'required|exists:rka_program,id',
            'programs.*.semester' => 'nullable|string|max:100',
            'programs.*.due_date' => 'nullable|string|max:50',
        ]);

        $now = now();
        $operatorId = auth()->id();

        DB::transaction(function () use ($submission, $validated, $now, $operatorId) {
            $submission->update([
                'finalisasi_operator_at' => $now,
                'finalisasi_operator_by' => $operatorId,
                'catatan_operator'       => $validated['catatan_operator'] ?? null,
            ]);

            // Simpan jadwal rencana realisasi final yang disepakati oleh Operator ARKAS
            if (!empty($validated['programs'])) {
                foreach ($validated['programs'] as $progData) {
                    $prog = RkaProgram::find($progData['id']);
                    if ($prog) {
                        $ew = is_array($prog->estimasi_waktu) ? $prog->estimasi_waktu : [];
                        if (!isset($ew['usulan_semester'])) {
                            $ew['usulan_semester'] = $ew['semester'] ?? null;
                        }
                        if (!isset($ew['usulan_due_date'])) {
                            $ew['usulan_due_date'] = $ew['due_date'] ?? null;
                        }
                        if (isset($progData['semester'])) {
                            $ew['semester'] = $progData['semester'];
                        }
                        if (isset($progData['due_date'])) {
                            $ew['due_date'] = $progData['due_date'];
                        }
                        $ew['final_by_operator'] = true;
                        $prog->estimasi_waktu = $ew;
                        $prog->save();
                    }
                }
            }

            // Cek apakah seluruh submission dalam periode ini sudah difinalisasi
            $allCount = RkaSubmission::where('periode_id', $submission->periode_id)
                ->where('status', 'selesai')
                ->count();
            $finalizedCount = RkaSubmission::where('periode_id', $submission->periode_id)
                ->where('status', 'selesai')
                ->whereNotNull('finalisasi_operator_at')
                ->count();

            if ($allCount > 0 && $allCount === $finalizedCount) {
                $submission->periode?->update([
                    'finalisasi_operator_at' => $now,
                    'finalisasi_operator_by' => $operatorId,
                ]);
            }
        });

        // Kirim notifikasi ke pengusul unit ini
        if ($submission->user_id) {
            NotifikasiService::kirim(
                $submission->user_id,
                'Finalisasi Alokasi Anggaran RKA Selesai',
                "Tim Operator ARKAS telah menyelesaikan finalisasi alokasi dana RKA TA {$submission->tahun_anggaran} untuk {$submission->unit_name}. Rincian alokasi resmi yang diterima kini dapat dilihat di menu Histori Pengajuan RKA.",
                '/rka/histori',
                'success'
            );
        }

        // Notifikasi ke Waka Sarpras & Admin
        $wakaUserIds = User::whereIn('role', ['waka', 'admin'])->pluck('id')->toArray();
        $opName = auth()->user()->name;
        $unitFinal = (float) $submission->programs->flatMap->items
            ->whereIn('keputusan', ['disetujui', 'disetujui_dengan_catatan'])
            ->sum('anggaran_jumlah');
        $unitFinalFormatted = 'Rp ' . number_format($unitFinal, 0, ',', '.');

        NotifikasiService::kirimMassal(
            $wakaUserIds,
            "Kertas Kerja RKA {$submission->unit_name} Difinalisasi",
            "Operator ARKAS ({$opName}) telah menyelesaikan finalisasi alokasi dana RKA TA {$submission->tahun_anggaran} untuk unit {$submission->unit_name} dengan total alokasi {$unitFinalFormatted}.",
            "/operator/rka/submission/{$submission->id}/kertas-kerja",
            'info'
        );

        return back()->with('success', "Kertas Kerja untuk {$submission->unit_name} berhasil difinalisasi! Nilai alokasi anggaran resmi kini telah diterbitkan kepada pengaju.");
    }

    /**
     * Buka kembali kunci finalisasi untuk satu unit pengaju.
     */
    public function bukaKunciFinalisasi($id)
    {
        $submission = RkaSubmission::with(['periode'])->findOrFail($id);

        DB::transaction(function () use ($submission) {
            $submission->update([
                'finalisasi_operator_at' => null,
                'finalisasi_operator_by' => null,
            ]);

            // Jika periode sebelumnya tercatat selesai, buka kembali
            if ($submission->periode && $submission->periode->finalisasi_operator_at) {
                $submission->periode->update([
                    'finalisasi_operator_at' => null,
                    'finalisasi_operator_by' => null,
                ]);
            }
        });

        return back()->with('success', "Kunci finalisasi untuk {$submission->unit_name} berhasil dibuka. Anda dapat mengedit kembali rincian anggaran.");
    }

    /**
     * Update 1 item anggaran dari Kertas Kerja.
     */
    public function updateItem(Request $request, $id)
    {
        $item = RkaItem::findOrFail($id);

        $validated = $request->validate([
            'anggaran_barang_jasa' => 'required|numeric|min:0',
            'anggaran_modal'       => 'required|numeric|min:0',
            'kode_rekening'        => 'nullable|string|max:255',
            'kode_prog'            => 'nullable|string|max:255',
            'kode_sub_prog'        => 'nullable|string|max:255',
            'kode_kegiatan'        => 'nullable|string|max:255',
            'lokasi_kegiatan'      => 'nullable|string|max:255',
        ]);

        $anggaranJumlah = $validated['anggaran_barang_jasa'] + $validated['anggaran_modal'];

        $item->update([
            'anggaran_barang_jasa' => $validated['anggaran_barang_jasa'],
            'anggaran_modal'       => $validated['anggaran_modal'],
            'anggaran_jumlah'      => $anggaranJumlah,
            'kode_rekening'        => $validated['kode_rekening'],
            'kode_prog'            => $validated['kode_prog'],
            'kode_sub_prog'        => $validated['kode_sub_prog'],
            'kode_kegiatan'        => $validated['kode_kegiatan'],
            'lokasi_kegiatan'      => $validated['lokasi_kegiatan'],
        ]);

        return back()->with('success', 'Data kertas kerja berhasil diperbarui.');
    }

    /**
     * Batch update alokasi belanja kertas kerja per unit submission, termasuk penyesuaian jadwal realisasi program.
     */
    public function batchUpdate(Request $request, $id)
    {
        $validated = $request->validate([
            'items'                        => 'nullable|array',
            'items.*.id'                   => 'required|exists:rka_item,id',
            'items.*.anggaran_barang_jasa' => 'required|numeric|min:0',
            'items.*.anggaran_modal'       => 'required|numeric|min:0',
            'items.*.kode_rekening'        => 'nullable|string|max:255',
            'items.*.kode_prog'            => 'nullable|string|max:255',
            'items.*.kode_sub_prog'        => 'nullable|string|max:255',
            'items.*.kode_kegiatan'        => 'nullable|string|max:255',
            'items.*.lokasi_kegiatan'      => 'nullable|string|max:255',
            'programs'                     => 'nullable|array',
            'programs.*.id'                => 'required|exists:rka_program,id',
            'programs.*.semester'          => 'nullable|string|max:100',
            'programs.*.due_date'          => 'nullable|string|max:50',
        ]);

        DB::transaction(function () use ($validated) {
            if (!empty($validated['items'])) {
                foreach ($validated['items'] as $itemData) {
                    $anggaranJumlah = ($itemData['anggaran_barang_jasa'] ?? 0) + ($itemData['anggaran_modal'] ?? 0);
                    RkaItem::where('id', $itemData['id'])->update([
                        'anggaran_barang_jasa' => $itemData['anggaran_barang_jasa'],
                        'anggaran_modal'       => $itemData['anggaran_modal'],
                        'anggaran_jumlah'      => $anggaranJumlah,
                        'kode_rekening'        => $itemData['kode_rekening'] ?? null,
                        'kode_prog'            => $itemData['kode_prog'] ?? null,
                        'kode_sub_prog'        => $itemData['kode_sub_prog'] ?? null,
                        'kode_kegiatan'        => $itemData['kode_kegiatan'] ?? null,
                        'lokasi_kegiatan'      => $itemData['lokasi_kegiatan'] ?? null,
                    ]);
                }
            }

            if (!empty($validated['programs'])) {
                foreach ($validated['programs'] as $progData) {
                    $prog = RkaProgram::find($progData['id']);
                    if ($prog) {
                        $ew = is_array($prog->estimasi_waktu) ? $prog->estimasi_waktu : [];
                        if (!isset($ew['usulan_semester'])) {
                            $ew['usulan_semester'] = $ew['semester'] ?? null;
                        }
                        if (!isset($ew['usulan_due_date'])) {
                            $ew['usulan_due_date'] = $ew['due_date'] ?? null;
                        }
                        if (isset($progData['semester'])) {
                            $ew['semester'] = $progData['semester'];
                        }
                        if (isset($progData['due_date'])) {
                            $ew['due_date'] = $progData['due_date'];
                        }
                        $ew['final_by_operator'] = true;
                        $prog->estimasi_waktu = $ew;
                        $prog->save();
                    }
                }
            }
        });

        return back()->with('success', 'Seluruh data alokasi kertas kerja dan rencana realisasi anggaran berhasil disimpan.');
    }

    /**
     * Update rencana realisasi (semester & due date) 1 program oleh Operator ARKAS.
     */
    public function updateProgramWaktu(Request $request, $id)
    {
        $program = RkaProgram::findOrFail($id);
        $request->validate([
            'semester' => 'nullable|string|max:100',
            'due_date' => 'nullable|string|max:50',
        ]);

        $ew = is_array($program->estimasi_waktu) ? $program->estimasi_waktu : [];
        if (!isset($ew['usulan_semester'])) {
            $ew['usulan_semester'] = $ew['semester'] ?? null;
        }
        if (!isset($ew['usulan_due_date'])) {
            $ew['usulan_due_date'] = $ew['due_date'] ?? null;
        }
        if ($request->has('semester')) {
            $ew['semester'] = $request->semester;
        }
        if ($request->has('due_date')) {
            $ew['due_date'] = $request->due_date;
        }
        $ew['final_by_operator'] = true;

        $program->estimasi_waktu = $ew;
        $program->save();

        return back()->with('success', "Rencana realisasi anggaran untuk kegiatan '{$program->nama_program}' berhasil diperbarui.");
    }

    /**
     * Export PDF Lembar Kertas Kerja untuk unit pengaju ini.
     */
    public function exportPdf($id)
    {
        $submission = RkaSubmission::with([
            'periode',
            'programs' => function ($q) {
                $q->orderBy('urutan')->with(['items' => function ($q) {
                    $q->whereIn('keputusan', ['disetujui', 'disetujui_dengan_catatan'])->orderBy('id');
                }]);
            }
        ])->findOrFail($id);

        $unitName = $submission->unit_name;
        $unitSlug = Str::slug($unitName);

        $pdf = Pdf::loadView('exports.kertas-kerja-pdf', [
            'periode'  => $submission->periode,
            'programs' => $submission->programs,
            'unitName' => $unitName,
        ])->setPaper('a4', 'landscape');

        return $pdf->download("Kertas-Kerja-RKA-{$unitSlug}-TA-{$submission->tahun_anggaran}.pdf");
    }

    /**
     * Export Excel Lembar Kertas Kerja untuk unit pengaju ini.
     */
    public function exportExcel($id)
    {
        $submission = RkaSubmission::with([
            'periode',
            'programs' => function ($q) {
                $q->orderBy('urutan')->with(['items' => function ($q) {
                    $q->whereIn('keputusan', ['disetujui', 'disetujui_dengan_catatan'])->orderBy('id');
                }]);
            }
        ])->findOrFail($id);

        $unitName = $submission->unit_name;
        $unitSlug = Str::slug($unitName);

        return Excel::download(
            new KertasKerjaExport($submission->periode, $submission->programs, $unitName),
            "Kertas-Kerja-RKA-{$unitSlug}-TA-{$submission->tahun_anggaran}.xlsx"
        );
    }
}
