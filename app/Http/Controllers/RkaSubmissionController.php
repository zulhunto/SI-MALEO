<?php

namespace App\Http\Controllers;

use App\Services\NotifikasiService;
use App\Services\RkaTemplateDocService;
use App\Models\RkaItem;
use App\Models\RkaPeriode;
use App\Models\RkaProgram;
use App\Models\RkaSubmission;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class RkaSubmissionController extends Controller
{
    private function getClosedPeriodeMessage(?RkaPeriode $periode): string
    {
        if ($periode && $periode->isExpired()) {
            $tglSelesai = $periode->tanggal_selesai?->translatedFormat('d M Y') ?? '-';
            return "Rentang waktu pengajuan RKA ({$periode->nama_periode}) telah berakhir pada {$tglSelesai}. Hubungi Waka Sarpras apabila diperlukan perpanjangan waktu.";
        }

        if ($periode && $periode->status === 'buka' && $periode->isBelumMulai()) {
            $tglMulai = $periode->tanggal_mulai?->translatedFormat('d M Y') ?? '-';
            return "Periode pengajuan RKA ({$periode->nama_periode}) belum dimulai dan dijadwalkan dibuka pada {$tglMulai}.";
        }

        return 'Periode pengajuan RKA sedang ditutup.';
    }

    /**
     * Halaman Pengajuan RKA (Kaprog & Koordinator Mapel)
     */
    public function index()
    {
        RkaPeriode::sinkronkanStatusOtomatis();
        $user = auth()->user();

        // Cek periode aktif (status 'buka' DAN dalam rentang tanggal)
        $periodeAktif = RkaPeriode::with('diperpanjangOleh:id,name')
            ->bukaAktif()
            ->latest('tahun_anggaran')
            ->latest('id')
            ->first();

        $submission = null;
        if ($periodeAktif) {
            // Ambil atau inisialisasi submission draft untuk user pada periode ini
            $submission = RkaSubmission::with(['programs.items', 'periode', 'programKeahlian'])
                ->where('user_id', $user->id)
                ->where('periode_id', $periodeAktif->id)
                ->first();

            if (!$submission) {
                $submission = RkaSubmission::create([
                    'periode_id'          => $periodeAktif->id,
                    'user_id'             => $user->id,
                    'program_keahlian_id' => $user->isKaprog() ? $user->program_keahlian_id : null,
                    'nama_mapel'          => $user->isKaprog() ? null : $user->getUnitName(),
                    'tahun_anggaran'      => $periodeAktif->tahun_anggaran,
                    'status'              => 'draft',
                ]);
                $submission->load(['programs.items', 'periode', 'programKeahlian']);
            }
        }

        if ($submission) {
            $submission->is_finalized_operator = $submission->isFinalizedByOperator();
        }

        // Periode terakhir untuk informasi jika saat ini tutup / waktu berakhir
        $periodeTerakhir = RkaPeriode::with('diperpanjangOleh:id,name')
            ->whereIn('status', ['buka', 'tutup'])
            ->latest('tahun_anggaran')
            ->latest('id')
            ->first()
            ?? RkaPeriode::with('diperpanjangOleh:id,name')
                ->latest('tahun_anggaran')
                ->latest('id')
                ->first();

        return Inertia::render('Rka/Pengajuan', [
            'periodeAktif'    => $periodeAktif,
            'periodeTerakhir' => $periodeTerakhir,
            'submission'      => $submission,
            'kategoriOptions' => \App\Models\RkaProgram::getKategoriOptions($user),
            'userUnit'        => $user->getUnitName(),
        ]);
    }

    /**
     * Unduh template Word (.docx) untuk memetakan usulan program & barang sesuai inputan sistem.
     * Template ini hanya dokumen bantu penyesuaian dan tidak untuk diunggah ke dalam sistem.
     */
    public function downloadTemplateDoc(RkaTemplateDocService $templateService)
    {
        $user = auth()->user();
        $periode = RkaPeriode::bukaAktif()
            ->latest('tahun_anggaran')
            ->latest('id')
            ->first()
            ?? RkaPeriode::latest('tahun_anggaran')->latest('id')->first();

        $tempPath = $templateService->generateTempFile($user, $periode);
        $tahun = $periode?->tahun_anggaran ?? date('Y');
        $unitSlug = str_replace([' ', '/', '\\'], '-', $user->getUnitName());
        $filename = "Template-Pemetaan-RKA-TA-{$tahun}-{$unitSlug}.docx";

        return response()
            ->download(
                $tempPath,
                $filename,
                ['Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']
            )
            ->deleteFileAfterSend(true);
    }

    /**
     * Halaman Tambah Program Kegiatan (Dedicated Page)
     */
    public function createProgram(Request $request)
    {
        RkaPeriode::sinkronkanStatusOtomatis();
        $user = auth()->user();
        $periodeAktif = RkaPeriode::bukaAktif()->latest('tahun_anggaran')->latest('id')->first();

        if (!$periodeAktif) {
            $periodeTerakhir = RkaPeriode::whereIn('status', ['buka', 'tutup'])
                ->latest('tahun_anggaran')
                ->latest('id')
                ->first()
                ?? RkaPeriode::latest('tahun_anggaran')->latest('id')->first();

            return redirect()->route('rka.pengajuan')->with('error', $this->getClosedPeriodeMessage($periodeTerakhir));
        }

        $submission = RkaSubmission::with(['programs.items', 'periode', 'programKeahlian'])
            ->where('user_id', $user->id)
            ->where('periode_id', $periodeAktif->id)
            ->first();

        if (!$submission) {
            $submission = RkaSubmission::create([
                'periode_id'          => $periodeAktif->id,
                'user_id'             => $user->id,
                'program_keahlian_id' => $user->isKaprog() ? $user->program_keahlian_id : null,
                'nama_mapel'          => $user->isKaprog() ? null : $user->getUnitName(),
                'tahun_anggaran'      => $periodeAktif->tahun_anggaran,
                'status'              => 'draft',
            ]);
            $submission->load(['programs.items', 'periode', 'programKeahlian']);
        }

        if ($submission->isFinalizedByOperator()) {
            return redirect()->route('rka.pengajuan')->with('error', 'Alokasi RKA unit Anda sudah difinalisasi oleh Operator ARKAS sehingga tidak dapat menambah program susulan.');
        }

        if (!$submission->bisaDirevisi() && !$submission->bisaTambahProgramSusulan()) {
            return redirect()->route('rka.pengajuan')->with('error', 'Pengajuan RKA ini sudah selesai ditinjau dan telah dikunci.');
        }

        $submission->is_finalized_operator = $submission->isFinalizedByOperator();

        return Inertia::render('Rka/ProgramForm', [
            'submission'      => $submission,
            'program'         => null,
            'isEdit'          => false,
            'kategoriOptions' => RkaProgram::getKategoriOptions($user),
            'userUnit'        => $user->getUnitName(),
            'periodeAktif'    => $periodeAktif,
        ]);
    }

    /**
     * Halaman Edit Program Kegiatan (Dedicated Page)
     */
    public function editProgram($programId)
    {
        RkaPeriode::sinkronkanStatusOtomatis();
        $user = auth()->user();
        $program = RkaProgram::with(['items', 'submission.periode', 'submission.programKeahlian'])->findOrFail($programId);
        $submission = $program->submission;

        if ($submission->user_id !== $user->id) {
            abort(403, 'Anda tidak memiliki hak akses pada program kegiatan ini.');
        }

        if ($submission->isFinalizedByOperator()) {
            return redirect()->route('rka.pengajuan')->with('error', 'Alokasi RKA unit Anda sudah difinalisasi oleh Operator ARKAS sehingga tidak dapat diubah.');
        }

        if ($program->isTerkunciPengaju()) {
            return redirect()->route('rka.pengajuan')->with('error', 'Program kegiatan ini sudah selesai ditinjau oleh Waka Sarpras dan telah dikunci.');
        }

        if (!$submission->bisaDirevisi()) {
            return redirect()->route('rka.pengajuan')->with('error', 'Pengajuan RKA ini sudah selesai ditinjau dan telah dikunci.');
        }

        if (!$submission->periode || !$submission->periode->isAktif()) {
            return redirect()->route('rka.pengajuan')->with('error', $this->getClosedPeriodeMessage($submission->periode));
        }

        $submission->is_finalized_operator = $submission->isFinalizedByOperator();

        return Inertia::render('Rka/ProgramForm', [
            'submission'      => $submission,
            'program'         => $program,
            'isEdit'          => true,
            'kategoriOptions' => RkaProgram::getKategoriOptions($user),
            'userUnit'        => $user->getUnitName(),
            'periodeAktif'    => $submission->periode,
        ]);
    }

    /**
     * Simpan / Perbarui 1 Kegiatan/Program beserta daftar itemnya (disimpan bertahap)
     */
    public function saveProgram(Request $request)
    {
        RkaPeriode::sinkronkanStatusOtomatis();
        $user = auth()->user();
        $validCategories = array_keys(\App\Models\RkaProgram::getKategoriOptions($user));

        $validated = $request->validate([
            'submission_id'      => 'required|exists:rka_submission,id',
            'program_id'         => 'nullable|exists:rka_program,id',
            'nama_program'       => 'required|string|max:255',
            'kategori_program'   => ['required', 'string', \Illuminate\Validation\Rule::in($validCategories)],
            'kategori_lainnya'   => 'nullable|string|max:255|required_if:kategori_program,lainnya',
            'estimasi_waktu'     => 'nullable',
            'items'              => 'required|array|min:1',
            'items.*.id'         => 'nullable|integer',
            'items.*.kebutuhan'  => 'required|string',
            'items.*.spesifikasi'=> 'nullable|string',
            'items.*.analisis_penggunaan' => 'nullable|string',
            'items.*.volume'     => 'required|integer|min:1',
            'items.*.satuan'     => 'required|string|max:50',
            'items.*.link_referensi' => 'nullable|string',
            'items.*.keterangan' => 'nullable|string',
        ]);

        $submission = RkaSubmission::with('periode')->findOrFail($validated['submission_id']);

        // Otorisasi kepemilikan
        if ($submission->user_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses pada pengajuan RKA ini.');
        }

        if ($submission->isFinalizedByOperator()) {
            abort(403, 'Alokasi RKA unit Anda sudah difinalisasi oleh Operator ARKAS sehingga tidak dapat menambah atau mengubah program.');
        }

        // Guard: Periode harus aktif (status buka DAN dalam rentang tanggal)
        if (!$submission->periode || !$submission->periode->isAktif()) {
            abort(403, $this->getClosedPeriodeMessage($submission->periode));
        }

        $isNewProgram = empty($validated['program_id']);

        // Guard: Pengajuan berstatus 'selesai' hanya boleh menambah program baru (susulan), bukan mengedit program lama
        if (!$submission->bisaDirevisi() && !$isNewProgram) {
            abort(403, 'Pengajuan RKA ini sudah selesai ditinjau dan telah dikunci.');
        }

        $wasCompleted = $submission->status === 'selesai';

        DB::transaction(function () use ($validated, $submission, $wasCompleted) {
            $isLainnya = $validated['kategori_program'] === 'lainnya';
            $kategoriLainnya = $isLainnya ? ($validated['kategori_lainnya'] ?? null) : null;
            $rawEw = $validated['estimasi_waktu'] ?? null;
            $estimasiWaktu = null;
            if (is_array($rawEw)) {
                $sem = trim((string)($rawEw['semester'] ?? ''));
                $due = trim((string)($rawEw['due_date'] ?? ''));
                if ($sem !== '' || $due !== '') {
                    $estimasiWaktu = [
                        'semester'        => $sem,
                        'due_date'        => $due,
                        'usulan_semester' => $sem,
                        'usulan_due_date' => $due,
                    ];
                } elseif (!empty($rawEw['waktu'])) {
                    $estimasiWaktu = [
                        'waktu'        => trim((string)$rawEw['waktu']),
                        'usulan_waktu' => trim((string)$rawEw['waktu']),
                    ];
                }
            } elseif (is_string($rawEw)) {
                $w = trim($rawEw);
                if ($w !== '') {
                    $estimasiWaktu = [
                        'waktu'        => $w,
                        'usulan_waktu' => $w,
                    ];
                }
            }

            if (!empty($validated['program_id'])) {
                $program = RkaProgram::with('items')->where('rka_submission_id', $submission->id)
                    ->findOrFail($validated['program_id']);

                if ($program->isTerkunciPengaju()) {
                    abort(403, 'Program kegiatan ini sudah selesai ditinjau Waka Sarpras dan tidak dapat diubah lagi.');
                }

                $program->update([
                    'nama_program'     => $validated['nama_program'],
                    'kategori_program' => $validated['kategori_program'],
                    'kategori_lainnya' => $kategoriLainnya,
                    'estimasi_waktu'   => $estimasiWaktu,
                ]);

                $existingItems = $program->items->keyBy('id');
                $submittedIds = [];

                foreach ($validated['items'] as $itemData) {
                    $itemId = $itemData['id'] ?? null;
                    if ($itemId && isset($existingItems[$itemId])) {
                        $existing = $existingItems[$itemId];
                        $submittedIds[] = $itemId;
                        $isAdjustedByWaka = $existing->keputusan === 'disetujui_dengan_catatan'
                            && ($existing->volume_usulan !== null || $existing->satuan_usulan !== null);

                        $newVol = $isAdjustedByWaka ? (int) $existing->volume : (int) $itemData['volume'];
                        $newSatuan = $isAdjustedByWaka ? $existing->satuan : $itemData['satuan'];
                        $newTotal = $existing->harga_satuan !== null ? ((float) $existing->harga_satuan * $newVol) : null;

                        $existing->update([
                            'kebutuhan'           => $itemData['kebutuhan'],
                            'spesifikasi'         => $itemData['spesifikasi'] ?? null,
                            'analisis_penggunaan' => $itemData['analisis_penggunaan'] ?? null,
                            'volume'              => $newVol,
                            'satuan'              => $newSatuan,
                            'link_referensi'      => $itemData['link_referensi'] ?? null,
                            'keterangan'          => $itemData['keterangan'] ?? null,
                            'total_harga'         => $newTotal,
                        ]);
                    } else {
                        $newItem = RkaItem::create([
                            'rka_program_id'      => $program->id,
                            'kebutuhan'           => $itemData['kebutuhan'],
                            'spesifikasi'         => $itemData['spesifikasi'] ?? null,
                            'analisis_penggunaan' => $itemData['analisis_penggunaan'] ?? null,
                            'volume'              => $itemData['volume'],
                            'satuan'              => $itemData['satuan'],
                            'link_referensi'      => $itemData['link_referensi'] ?? null,
                            'keterangan'          => $itemData['keterangan'] ?? null,
                        ]);
                        $submittedIds[] = $newItem->id;
                    }
                }

                // Hapus item lama yang dihapus dari form oleh pengaju
                $program->items()->whereNotIn('id', $submittedIds)->delete();
            } else {
                $maxUrutan = RkaProgram::where('rka_submission_id', $submission->id)->max('urutan') ?? 0;
                $program = RkaProgram::create([
                    'rka_submission_id' => $submission->id,
                    'nama_program'      => $validated['nama_program'],
                    'kategori_program'  => $validated['kategori_program'],
                    'kategori_lainnya'  => $kategoriLainnya,
                    'urutan'            => $maxUrutan + 1,
                    'estimasi_waktu'    => $estimasiWaktu,
                ]);

                foreach ($validated['items'] as $itemData) {
                    RkaItem::create([
                        'rka_program_id'      => $program->id,
                        'kebutuhan'           => $itemData['kebutuhan'],
                        'spesifikasi'         => $itemData['spesifikasi'] ?? null,
                        'analisis_penggunaan' => $itemData['analisis_penggunaan'] ?? null,
                        'volume'              => $itemData['volume'],
                        'satuan'              => $itemData['satuan'],
                        'link_referensi'      => $itemData['link_referensi'] ?? null,
                        'keterangan'          => $itemData['keterangan'] ?? null,
                    ]);
                }

                // Bila sebelumnya peninjauan sudah selesai, kembalikan ke 'diperiksa' untuk meninjau program susulan
                if ($wasCompleted) {
                    $submission->update(['status' => 'diperiksa']);
                }
            }
        });

        $successMsg = $wasCompleted
            ? 'Program susulan berhasil ditambahkan! Klik "Kirim Usulan Tambahan" untuk mengirimkannya ke Waka Sarpras.'
            : 'Program kegiatan dan rincian item berhasil disimpan!';

        return redirect()->route('rka.pengajuan')->with('success', $successMsg);
    }

    /**
     * Pengaju menyertakan / memperbarui analisis penggunaan untuk item (khususnya yang disetujui dengan catatan)
     */
    public function updateItemAnalisis(Request $request, $itemId)
    {
        $user = auth()->user();
        $item = RkaItem::with(['program.submission.periode'])->findOrFail($itemId);
        $submission = $item->program?->submission;

        if (!$submission || $submission->user_id !== $user->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah item ini.');
        }

        if ($item->program?->isTerkunciPengaju()) {
            return back()->with('error', 'Program kegiatan ini sudah selesai ditinjau dan telah dikunci.');
        }

        if (!$submission->bisaDirevisi()) {
            return back()->with('error', 'Pengajuan RKA ini sudah selesai ditinjau dan telah dikunci.');
        }

        $validated = $request->validate([
            'analisis_penggunaan' => 'required|string|min:5',
        ], [
            'analisis_penggunaan.required' => 'Analisis penggunaan wajib diisi.',
            'analisis_penggunaan.min'      => 'Analisis penggunaan minimal 5 karakter.',
        ]);

        $item->update([
            'analisis_penggunaan' => trim($validated['analisis_penggunaan']),
        ]);

        // Kirim notifikasi ke Waka Sarpras & Admin bahwa pengaju telah melampirkan analisis penggunaan
        $wakaUserIds = User::whereIn('role', ['waka', 'admin'])->pluck('id')->toArray();
        $unitName = $submission->unit_name;

        NotifikasiService::kirimMassal(
            $wakaUserIds,
            'Analisis Penggunaan Disertakan',
            "Pengaju ({$unitName}) telah menyertakan analisis penggunaan untuk barang '{$item->kebutuhan}' ({$item->volume} {$item->satuan}).",
            "/waka/rka/{$submission->id}/review",
            'info'
        );

        return back()->with('success', "Analisis penggunaan untuk '{$item->kebutuhan}' berhasil disimpan!");
    }

    /**
     * Hapus 1 Kegiatan/Program beserta itemnya
     */
    public function deleteProgram($programId)
    {
        RkaPeriode::sinkronkanStatusOtomatis();
        $program = RkaProgram::with('submission.periode')->findOrFail($programId);
        $submission = $program->submission;

        if ($submission->user_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus program ini.');
        }

        if ($submission->isFinalizedByOperator()) {
            abort(403, 'Alokasi RKA unit Anda sudah difinalisasi oleh Operator ARKAS.');
        }

        if ($program->isTerkunciPengaju()) {
            abort(403, 'Program kegiatan ini sudah selesai ditinjau oleh Waka Sarpras dan tidak dapat dihapus.');
        }

        // Guard: Pengajuan hanya boleh dihapus programnya jika belum 'selesai'
        if (!$submission->bisaDirevisi()) {
            abort(403, 'Pengajuan RKA ini sudah selesai ditinjau dan telah dikunci.');
        }

        if (!$submission->periode || !$submission->periode->isAktif()) {
            abort(403, $this->getClosedPeriodeMessage($submission->periode));
        }

        $program->delete();

        // Jika program susulan dibatalkan seluruhnya dan seluruh program tersisa terkunci + sudah dinilai, kembalikan ke 'selesai'
        $hasUnlockedProgram = $submission->programs()->where('dikunci_pengaju', false)->exists();
        $hasUnreviewedItem = $submission->programs()->whereHas('items', fn($q) => $q->whereNull('keputusan'))->exists();
        if (!is_null($submission->tanggal_selesai) && !$hasUnlockedProgram && !$hasUnreviewedItem) {
            $submission->update(['status' => 'selesai']);
        }

        return back()->with('success', 'Program kegiatan berhasil dihapus.');
    }

    /**
     * Submit seluruh RKA (semua program & item) ke Waka
     */
    public function submitRka($submissionId)
    {
        RkaPeriode::sinkronkanStatusOtomatis();
        $submission = RkaSubmission::with(['programs.items', 'periode'])->findOrFail($submissionId);

        if ($submission->user_id !== auth()->id()) {
            abort(403, 'Anda tidak berhak mengirimkan pengajuan ini.');
        }

        if (!$submission->bisaDirevisi()) {
            abort(403, 'Pengajuan RKA ini sudah selesai ditinjau dan tidak dapat dikirim ulang.');
        }

        if (!$submission->periode || !$submission->periode->isAktif()) {
            abort(403, $this->getClosedPeriodeMessage($submission->periode));
        }

        if ($submission->programs->isEmpty()) {
            return back()->with('error', 'Anda harus mengisi minimal 1 program kegiatan sebelum mengirimkan RKA.');
        }

        $totalItems = $submission->programs->sum(fn($p) => $p->items->count());
        if ($totalItems === 0) {
            return back()->with('error', 'Program kegiatan Anda belum memiliki rincian item.');
        }

        if ($submission->isFinalizedByOperator()) {
            abort(403, 'Alokasi RKA unit Anda sudah difinalisasi oleh Operator ARKAS.');
        }

        $hasSusulanPrograms = $submission->programs()->where('dikunci_pengaju', true)->exists();

        $submission->update([
            'status'            => 'diajukan',
            'tanggal_pengajuan' => now(),
        ]);

        // Kirim notifikasi ke Waka Sarpras & Admin
        $wakaUserIds = User::whereIn('role', ['waka', 'admin'])->pluck('id')->toArray();
        $senderName = auth()->user()->name;
        $unitName = auth()->user()->isKaprog() 
            ? (auth()->user()->programKeahlian?->nama_program_keahlian ?? 'Program Keahlian')
            : (auth()->user()->mapel ? 'Mapel ' . auth()->user()->mapel : 'Koordinator Mapel');

        $notifTitle = $hasSusulanPrograms ? 'Pengajuan Program Tambahan RKA' : 'Pengajuan RKA Baru';
        $notifBody = $hasSusulanPrograms
            ? "Pengaju {$senderName} ({$unitName}) menambahkan program susulan pada RKA TA {$submission->tahun_anggaran}. Harap tinjau program tambahan tersebut."
            : "Pengajuan RKA TA {$submission->tahun_anggaran} telah diajukan oleh {$senderName} ({$unitName}).";

        NotifikasiService::kirimMassal(
            $wakaUserIds,
            $notifTitle,
            $notifBody,
            "/waka/rka/{$submission->id}/review",
            'info'
        );

        $flashMsg = $hasSusulanPrograms
            ? 'Usulan program tambahan berhasil dikirim ke Waka Sarpras!'
            : 'Pengajuan RKA berhasil dikirim ke Waka Sarpras! Anda tetap dapat melakukan revisi selama peninjauan belum selesai.';

        return back()->with('success', $flashMsg);
    }

    /**
     * Histori Pengajuan RKA milik submitter
     */
    public function histori()
    {
        $user = auth()->user();

        $query = RkaSubmission::with(['periode', 'programs.items', 'programKeahlian']);

        if ($user->program_keahlian_id) {
            $query->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                  ->orWhere('program_keahlian_id', $user->program_keahlian_id);
            });
        } elseif ($user->isWaka()) {
            // Waka Sarpras pada menu "Histori Pengajuan RKA" hanya melihat usulan miliknya sendiri
            $query->where('user_id', $user->id);
        } elseif (!$user->isAdmin() && !in_array($user->role, ['sarpras', 'kepsek', 'operator'])) {
            $query->where('user_id', $user->id);
        }

        $submissions = $query->orderBy('created_at', 'desc')->get();

        $isPrivileged = $user->isWaka() || $user->isAdmin() || in_array($user->role, ['sarpras', 'operator']);

        // Format submissions
        $submissions = $submissions->map(function ($sub) use ($isPrivileged) {
            $isFinalized = $sub->isFinalizedByOperator();
            $finalDate = $sub->finalisasi_operator_at ?? $sub->periode?->finalisasi_operator_at;

            // Jika user adalah pengaju (Kaprog/Guru/dll) dan alokasi belum difinalisasi oleh Operator:
            // Sembunyikan harga Waka (harga_satuan, total_harga) dan nilai anggaran sebelum finalisasi
            if (!$isPrivileged && !$isFinalized) {
                $sub->programs->each(function ($prog) {
                    $prog->items->each(function ($item) {
                        $item->harga_satuan = null;
                        $item->total_harga = null;
                        $item->anggaran_barang_jasa = 0;
                        $item->anggaran_modal = 0;
                        $item->anggaran_jumlah = 0;
                    });
                });
            }

            $sub->is_finalized_operator = $isFinalized;
            $sub->finalisasi_operator_at_formatted = $finalDate?->format('d M Y H:i');
            $sub->tanggal_selesai_formatted = $sub->tanggal_selesai?->translatedFormat('d M Y');
            $sub->tanggal_pengajuan_formatted = $sub->tanggal_pengajuan?->translatedFormat('d M Y');
            $sub->total_anggaran_final = $isFinalized ? $sub->totalAnggaranFinalOperator() : 0;

            return $sub;
        });

        // Opsi A: Pengajuan yang belum difinalisasi oleh Operator tetap berada di "Dalam Proses"
        $dalamProses = $submissions->filter(function ($sub) {
            return $sub->status !== 'selesai' || !$sub->is_finalized_operator;
        })->values();

        // Hanya pengajuan yang telah selesai ditinjau Waka DAN telah difinalisasi Operator yang masuk "Selesai / Diputuskan"
        $diputuskan = $submissions->filter(function ($sub) {
            return $sub->status === 'selesai' && $sub->is_finalized_operator;
        })->values();

        return Inertia::render('Rka/Histori', [
            'dalamProses' => $dalamProses,
            'diputuskan'  => $diputuskan,
        ]);
    }

    /**
     * Unduh PDF Keputusan RKA resmi (TANPA HARGA) untuk pengaju
     */
    public function downloadDecisionPdf($submissionId)
    {
        $submission = RkaSubmission::with(['periode', 'user', 'programKeahlian', 'programs.items'])
            ->findOrFail($submissionId);

        $currentUser = auth()->user();
        if (!$currentUser) {
            abort(401);
        }

        $isAuthorized = $submission->user_id === $currentUser->id
            || ($currentUser->program_keahlian_id && $currentUser->program_keahlian_id == $submission->program_keahlian_id)
            || $currentUser->isWaka()
            || $currentUser->isAdmin()
            || $currentUser->isKepsek()
            || $currentUser->isOperator()
            || in_array($currentUser->role, ['sarpras', 'admin', 'operator', 'kepsek', 'waka']);

        if (!$isAuthorized) {
            abort(403, 'Akses tidak diizinkan.');
        }

        if ($submission->status !== 'selesai' && !$currentUser->isWaka() && !$currentUser->isAdmin() && !in_array($currentUser->role, ['sarpras', 'admin', 'waka'])) {
            abort(403, 'Surat keputusan belum tersedia karena proses peninjauan belum selesai.');
        }

        $pdf = Pdf::loadView('exports.rka-keputusan-pdf', [
            'submission' => $submission,
        ])->setPaper('a4', 'landscape');

        $unitSanitized = str_replace([' ', '/', '\\'], '-', $submission->unit_name);

        return $pdf->download("Keputusan-RKA-{$submission->tahun_anggaran}-{$unitSanitized}.pdf");
    }

    /**
     * Unduh PDF Rekap Alokasi Anggaran RKA (Hasil Finalisasi ARKAS)
     */
    public function downloadAlokasiPdf($submissionId)
    {
        $submission = RkaSubmission::with(['periode', 'user', 'programKeahlian', 'programs.items'])
            ->findOrFail($submissionId);

        $currentUser = auth()->user();
        if (!$currentUser) {
            abort(401);
        }

        $isAuthorized = $submission->user_id === $currentUser->id
            || ($currentUser->program_keahlian_id && $currentUser->program_keahlian_id == $submission->program_keahlian_id)
            || $currentUser->isWaka()
            || $currentUser->isAdmin()
            || $currentUser->isKepsek()
            || $currentUser->isOperator()
            || in_array($currentUser->role, ['sarpras', 'admin', 'operator', 'kepsek', 'waka']);

        if (!$isAuthorized) {
            abort(403, 'Akses tidak diizinkan.');
        }

        if (!$submission->isFinalizedByOperator() && !$currentUser->isWaka() && !$currentUser->isAdmin() && !$currentUser->isOperator()) {
            abort(403, 'Rekap Alokasi Anggaran belum dapat diunduh karena masih dalam proses finalisasi oleh Tim ARKAS.');
        }

        $pdf = Pdf::loadView('exports.rka-alokasi-pdf', [
            'submission' => $submission,
        ])->setPaper('a4', 'landscape');

        $unitSanitized = str_replace([' ', '/', '\\'], '-', $submission->unit_name);

        return $pdf->download("Rekap-Alokasi-RKA-{$submission->tahun_anggaran}-{$unitSanitized}.pdf");
    }
}
