<?php

namespace App\Http\Controllers;

use App\Exports\RkaSubmissionExport;
use App\Services\NotifikasiService;
use App\Models\RkaItem;
use App\Models\RkaPeriode;
use App\Models\RkaProgram;
use App\Models\RkaSubmission;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Inertia\Inertia;

class WakaRkaController extends Controller
{
    private function ensureCanManagePeriode(): User
    {
        $user = auth()->user();
        if (!$user || !in_array($user->role, ['waka', 'admin', 'sarpras'])) {
            abort(403, 'Akses terbatas untuk Waka Sarpras dan Admin.');
        }

        return $user;
    }

    /**
     * Kumpulkan ID seluruh user pengusul RKA (Kaprog, Koordinator Mapel, & Guru/Waka berizin rka_pengajuan).
     *
     * @return array<int>
     */
    private function getRkaSubmitterIds(?int $periodeId = null): array
    {
        $ids = User::with('tipeUser')
            ->where(function ($q) {
                $q->whereIn('role', ['kaprog', 'koordinator_mapel'])
                  ->orWhereNotNull('tipe_user_id');
            })
            ->get()
            ->filter(function (User $u) {
                if (in_array($u->role, ['kaprog', 'koordinator_mapel'])) {
                    return true;
                }
                return $u->tipeUser && $u->tipeUser->hasPermission('rka_pengajuan');
            })
            ->pluck('id');

        if ($periodeId) {
            $existingIds = RkaSubmission::where('periode_id', $periodeId)->pluck('user_id');
            $ids = $ids->merge($existingIds);
        }

        return $ids->filter()->unique()->values()->toArray();
    }

    /**
     * Halaman Utama Pengelolaan & Review RKA (Waka)
     */
    public function index()
    {
        RkaPeriode::sinkronkanStatusOtomatis();

        $periodes = RkaPeriode::with(['diperpanjangOleh:id,name'])
            ->withCount([
                'submissions' => fn($q) => $q->where('status', '!=', 'draft'),
            ])
            ->whereIn('status', ['buka', 'tutup'])
            ->orderBy('tahun_anggaran', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $submissions = RkaSubmission::with(['user', 'programKeahlian', 'periode', 'programs.items'])
            ->whereHas('periode', fn($q) => $q->whereIn('status', ['buka', 'tutup']))
            ->where('status', '!=', 'draft')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($s) {
                $totalItems = $s->programs->sum(fn($p) => $p->items->count());
                $totalDisetujui = $s->programs->sum(fn($p) => $p->items->whereIn('keputusan', ['disetujui', 'disetujui_dengan_catatan'])->count());
                $unreviewedCount = $s->programs->sum(fn($p) => $p->items->whereNull('keputusan')->count());
                $hasSusulan = $s->programs->contains(fn($p) => !$p->dikunci_pengaju)
                    && $s->programs->contains(fn($p) => (bool) $p->dikunci_pengaju);
                $totalAnggaran = $s->totalAnggaranDisetujui();

                return [
                    'id'                  => $s->id,
                    'pengaju_nama'        => $s->user?->name ?? '-',
                    'pengaju_role'        => $s->user?->role ?? '-',
                    'pengaju_unit'        => $s->unit_name,
                    'tahun_anggaran'      => $s->tahun_anggaran,
                    'status'              => $s->status,
                    'tanggal_pengajuan'   => $s->tanggal_pengajuan?->format('d M Y H:i'),
                    'total_program'       => $s->programs->count(),
                    'total_item'          => $totalItems,
                    'total_disetujui'     => $totalDisetujui,
                    'unreviewed_count'    => $unreviewedCount,
                    'has_susulan'         => $hasSusulan,
                    'total_anggaran'      => $totalAnggaran,
                    'catatan_waka'        => $s->catatan_waka,
                    'periode_status'      => $s->periode?->status ?? 'tutup',
                    'periode_nama'        => $s->periode?->nama_periode ?? '-',
                ];
            });

        return Inertia::render('Waka/Rka/Index', [
            'periodes'    => $periodes,
            'submissions' => $submissions,
            'today'       => now()->toDateString(),
            'stats'       => [
                'total_submission' => $submissions->count(),
                'belum_diperiksa'  => $submissions->where('status', 'diajukan')->count(),
                'sedang_diperiksa' => $submissions->where('status', 'diperiksa')->count(),
                'selesai'          => $submissions->where('status', 'selesai')->count(),
            ],
        ]);
    }

    /**
     * Buka periode pengajuan RKA baru untuk Tahun Anggaran X
     */
    public function storePeriode(Request $request)
    {
        $user = $this->ensureCanManagePeriode();

        $validated = $request->validate([
            'tahun_anggaran'   => 'required|integer|min:2020|max:2050',
            'nama_periode'     => 'required|string|max:255',
            'tanggal_mulai'    => 'required|date',
            'tanggal_selesai'  => 'required|date|after_or_equal:tanggal_mulai',
            'keterangan'       => 'nullable|string',
        ]);

        $validated['tanggal_selesai_awal'] = $validated['tanggal_selesai'];
        $validated['jumlah_perpanjangan'] = 0;
        $validated['status'] = 'buka';
        $validated['created_by'] = $user->id;

        $periode = RkaPeriode::create($validated);

        // Kirim notifikasi ke seluruh pengusul RKA
        NotifikasiService::kirimMassal(
            $this->getRkaSubmitterIds(),
            'Periode RKA Dibuka',
            "Pengajuan RKA untuk Tahun Anggaran {$periode->tahun_anggaran} telah dibuka oleh Waka Sarpras. Silakan isi form usulan kegiatan Anda.",
            '/rka/pengajuan',
            'info'
        );

        return back()->with('success', "Periode RKA TA {$periode->tahun_anggaran} berhasil dibuka dan notifikasi telah dikirim ke seluruh Kaprog & Koordinator Mapel!");
    }

    private function notifyRkaExtension(RkaPeriode $periode, string $tanggalSelesai, ?string $alasan = null, bool $reopened = false): string
    {
        $endFormatted = Carbon::parse($tanggalSelesai)->translatedFormat('d M Y');
        $alasanText = !empty(trim($alasan ?? '')) ? ' Catatan: ' . trim($alasan) : '';

        $judul = $reopened ? 'Periode RKA Dibuka Kembali & Diperpanjang' : 'Perpanjangan Waktu Pengajuan RKA';
        $pesan = $reopened
            ? "Pengajuan RKA {$periode->nama_periode} (TA {$periode->tahun_anggaran}) telah dibuka kembali dan diperpanjang hingga {$endFormatted}.{$alasanText}"
            : "Batas waktu pengajuan RKA {$periode->nama_periode} (TA {$periode->tahun_anggaran}) telah diperpanjang hingga {$endFormatted}.{$alasanText}";

        NotifikasiService::kirimMassal(
            $this->getRkaSubmitterIds($periode->id),
            $judul,
            $pesan,
            '/rka/pengajuan',
            'info'
        );

        return $endFormatted;
    }

    /**
     * Toggle status periode (buka / tutup)
     */
    public function togglePeriode(Request $request, $id)
    {
        $user = $this->ensureCanManagePeriode();
        RkaPeriode::sinkronkanStatusOtomatis();

        $periode = RkaPeriode::findOrFail($id);

        if ($periode->status === 'selesai') {
            return back()->with('error', 'Periode RKA yang telah selesai tidak dapat dibuka atau diubah kembali.');
        }

        if ($periode->status === 'buka') {
            $periode->update([
                'status'              => 'tutup',
                'ditutup_otomatis_at' => null,
            ]);

            return back()->with('success', "Periode RKA TA {$periode->tahun_anggaran} berhasil ditutup.");
        }

        $today = now()->toDateString();

        // Jika periode yang ingin dibuka sudah lewat tanggal selesai, wajib perpanjang tanggal selesai minimal hingga hari ini
        if ($periode->isExpired()) {
            $validated = $request->validate([
                'tanggal_selesai'     => ['required', 'date', 'after_or_equal:' . $today],
                'alasan_perpanjangan' => ['nullable', 'string', 'max:1000'],
            ], [
                'tanggal_selesai.required'       => 'Rentang waktu periode ini telah berakhir. Tentukan batas tanggal selesai baru untuk membuka kembali periode.',
                'tanggal_selesai.after_or_equal' => 'Tanggal selesai baru minimal harus hari ini (' . now()->translatedFormat('d M Y') . ').',
            ]);

            $periode->perpanjangWaktu(
                $validated['tanggal_selesai'],
                $validated['alasan_perpanjangan'] ?? null,
                $user,
                true
            );

            $endFormatted = $this->notifyRkaExtension(
                $periode,
                $validated['tanggal_selesai'],
                $validated['alasan_perpanjangan'] ?? null,
                true
            );

            return back()->with('success', "Periode RKA TA {$periode->tahun_anggaran} berhasil dibuka kembali dan diperpanjang hingga {$endFormatted}.");
        }

        // Jika periode belum berakhir namun Waka memilih memperpanjang batas waktu sekaligus saat membuka
        if ($request->filled('tanggal_selesai')) {
            $dayAfterCurrentEnd = $periode->tanggal_selesai->copy()->addDay()->toDateString();
            $minDate = $today > $dayAfterCurrentEnd ? $today : $dayAfterCurrentEnd;

            $validated = $request->validate([
                'tanggal_selesai'     => ['required', 'date', 'after_or_equal:' . $minDate],
                'alasan_perpanjangan' => ['nullable', 'string', 'max:1000'],
            ], [
                'tanggal_selesai.after_or_equal' => 'Tanggal selesai perpanjangan minimal harus ' . Carbon::parse($minDate)->translatedFormat('d M Y') . '.',
            ]);

            $periode->perpanjangWaktu(
                $validated['tanggal_selesai'],
                $validated['alasan_perpanjangan'] ?? null,
                $user,
                true
            );

            $endFormatted = $this->notifyRkaExtension(
                $periode,
                $validated['tanggal_selesai'],
                $validated['alasan_perpanjangan'] ?? null,
                true
            );

            return back()->with('success', "Periode RKA TA {$periode->tahun_anggaran} berhasil dibuka dan diperpanjang hingga {$endFormatted}.");
        }

        $periode->update([
            'status'              => 'buka',
            'ditutup_otomatis_at' => null,
        ]);

        return back()->with('success', "Periode RKA TA {$periode->tahun_anggaran} berhasil dibuka.");
    }

    /**
     * Perpanjang batas waktu pengajuan RKA
     */
    public function extendPeriode(Request $request, $id)
    {
        $user = $this->ensureCanManagePeriode();
        RkaPeriode::sinkronkanStatusOtomatis();

        $periode = RkaPeriode::findOrFail($id);

        if ($periode->status === 'selesai') {
            return back()->with('error', 'Periode RKA yang telah selesai (arsip) tidak dapat diperpanjang lagi.');
        }

        $wasClosed = $periode->status === 'tutup';
        $today = now()->toDateString();
        $dayAfterCurrentEnd = $periode->tanggal_selesai->copy()->addDay()->toDateString();
        $minDate = $today > $dayAfterCurrentEnd ? $today : $dayAfterCurrentEnd;

        $validated = $request->validate([
            'tanggal_selesai'     => ['required', 'date', 'after_or_equal:' . $minDate],
            'alasan_perpanjangan' => ['nullable', 'string', 'max:1000'],
            'buka_kembali'        => ['nullable', 'boolean'],
        ], [
            'tanggal_selesai.required'       => 'Tanggal selesai baru wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai perpanjangan minimal harus ' . Carbon::parse($minDate)->translatedFormat('d M Y') . '.',
        ]);

        $bukaKembali = $periode->status === 'buka'
            ? true
            : ($request->has('buka_kembali') ? (bool) $validated['buka_kembali'] : true);

        $periode->perpanjangWaktu(
            $validated['tanggal_selesai'],
            $validated['alasan_perpanjangan'] ?? null,
            $user,
            $bukaKembali
        );

        if ($periode->status === 'buka') {
            $endFormatted = $this->notifyRkaExtension(
                $periode,
                $validated['tanggal_selesai'],
                $validated['alasan_perpanjangan'] ?? null,
                $wasClosed
            );
        } else {
            $endFormatted = Carbon::parse($validated['tanggal_selesai'])->translatedFormat('d M Y');
        }

        $statusSuffix = $periode->status === 'buka'
            ? ' dan notifikasi otomatis dikirim ke pengusul.'
            : ' (status periode tetap Tutup).';

        return back()->with('success', "Waktu pengajuan RKA TA {$periode->tahun_anggaran} berhasil diperpanjang hingga {$endFormatted}{$statusSuffix}");
    }

    /**
     * Selesaikan periode RKA secara permanen (terarsip ke Histori RKA)
     */
    public function finishPeriode($id)
    {
        $this->ensureCanManagePeriode();
        $periode = RkaPeriode::findOrFail($id);

        if ($periode->status === 'selesai') {
            return back()->with('error', 'Periode RKA ini sudah diselesaikan sebelumnya.');
        }

        $periode->update([
            'status'              => 'selesai',
            'ditutup_otomatis_at' => null,
        ]);

        return back()->with('success', "Periode RKA TA {$periode->tahun_anggaran} berhasil diselesaikan dan diarsipkan ke Histori RKA.");
    }

    /**
     * Halaman Arsip & Histori RKA (Khusus Periode yang Telah Selesai)
     */
    public function histori(Request $request)
    {
        $closedPeriodes = RkaPeriode::where('status', 'selesai')
            ->orderBy('tahun_anggaran', 'desc')
            ->get();

        $selectedTahun = $request->query('tahun');
        if (!$selectedTahun && $closedPeriodes->isNotEmpty()) {
            $selectedTahun = (string) $closedPeriodes->first()->tahun_anggaran;
        }

        $query = RkaSubmission::with(['user', 'programKeahlian', 'periode', 'programs.items'])
            ->whereHas('periode', fn($q) => $q->where('status', 'selesai'))
            ->where('status', 'selesai');

        if ($selectedTahun) {
            $query->where('tahun_anggaran', $selectedTahun);
        }

        $submissions = $query->orderBy('tanggal_selesai', 'desc')
            ->get()
            ->map(function ($s) {
                $totalItems = $s->programs->sum(fn($p) => $p->items->count());
                $approvedItems = $s->programs->flatMap->items->where('keputusan', 'disetujui');
                $totalDisetujui = $approvedItems->count();
                $totalAnggaran = (float) $approvedItems->sum('total_harga');

                return [
                    'id'                => $s->id,
                    'pengaju_nama'      => $s->user?->name ?? '-',
                    'pengaju_role'      => $s->user?->role ?? '-',
                    'pengaju_unit'      => $s->unit_name,
                    'tahun_anggaran'    => $s->tahun_anggaran,
                    'status'            => $s->status,
                    'tanggal_pengajuan' => $s->tanggal_pengajuan?->format('d M Y H:i'),
                    'tanggal_selesai'   => $s->tanggal_selesai?->format('d M Y H:i'),
                    'total_program'     => $s->programs->count(),
                    'total_item'        => $totalItems,
                    'total_disetujui'   => $totalDisetujui,
                    'total_anggaran'    => $totalAnggaran,
                    'catatan_waka'      => $s->catatan_waka,
                    'periode_status'    => 'tutup',
                    'periode_nama'      => $s->periode?->nama_periode ?? '-',
                    'programs'          => $s->programs->map(fn($p) => [
                        'id'            => $p->id,
                        'nama_program'  => $p->nama_program,
                        'urutan'        => $p->urutan,
                        'items'         => $p->items->whereIn('keputusan', ['disetujui', 'disetujui_dengan_catatan'])->values()->map(fn($it) => [
                            'id'                   => $it->id,
                            'kebutuhan'            => $it->kebutuhan,
                            'spesifikasi'          => $it->spesifikasi,
                            'volume'               => $it->volume,
                            'volume_usulan'        => $it->volume_usulan,
                            'satuan'               => $it->satuan,
                            'satuan_usulan'        => $it->satuan_usulan,
                            'harga_satuan'         => $it->harga_satuan,
                            'total_harga'          => $it->total_harga,
                            'status_tindak_lanjut' => $it->status_tindak_lanjut,
                        ]),
                    ])->filter(fn($p) => $p['items']->isNotEmpty())->values(),
                ];
            });

        $availableYears = $closedPeriodes->pluck('tahun_anggaran')->unique()->values();

        return Inertia::render('Waka/Rka/Histori', [
            'periodes'       => $closedPeriodes,
            'submissions'    => $submissions,
            'selectedTahun'  => $selectedTahun ? (int) $selectedTahun : null,
            'availableYears' => $availableYears,
            'stats'          => [
                'total_submission' => $submissions->count(),
                'total_disetujui'  => $submissions->sum('total_disetujui'),
                'total_anggaran'   => $submissions->sum('total_anggaran'),
                'total_periode'    => $closedPeriodes->count(),
            ],
        ]);
    }

    /**
     * Halaman Detail Arsip RKA (Read-Only)
     */
    public function detailHistori($submissionId)
    {
        $submission = RkaSubmission::with(['user', 'programKeahlian', 'periode', 'programs.items'])
            ->whereHas('periode', fn($q) => $q->whereIn('status', ['tutup', 'selesai']))
            ->findOrFail($submissionId);

        return Inertia::render('Waka/Rka/DetailHistori', [
            'submission' => $submission,
            'pengajuUnit' => $submission->unit_name,
            'isReadOnly' => true,
        ]);
    }

    /**
     * Halaman Review satu pengajuan RKA secara utuh (semua program & item)
     */
    public function review($submissionId)
    {
        $submission = RkaSubmission::with(['user', 'programKeahlian', 'periode', 'programs.items'])
            ->findOrFail($submissionId);

        if ($submission->status === 'draft') {
            abort(404, 'Pengajuan RKA ini masih berupa Draf dan belum diajukan oleh pengusul.');
        }

        // Jika periode telah diselesaikan, alihkan ke arsip histori read-only
        if ($submission->periode?->status === 'selesai') {
            return redirect()->route('waka.rka.histori.detail', $submission->id);
        }

        return Inertia::render('Waka/Rka/Review', [
            'submission' => $submission,
            'pengajuUnit' => $submission->unit_name,
        ]);
    }

    /**
     * Ubah status submission secara umum (contoh: Belum Diperiksa -> Diperiksa) + catatan umum Waka
     */
    public function updateStatus(Request $request, $submissionId)
    {
        $submission = RkaSubmission::with('periode')->findOrFail($submissionId);

        if ($submission->periode?->status === 'selesai') {
            return back()->with('error', 'Periode RKA ini telah diselesaikan (arsip). Data tidak dapat diubah lagi.');
        }

        $validated = $request->validate([
            'status'       => 'required|in:diajukan,diperiksa',
            'catatan_waka' => 'nullable|string',
        ]);

        $submission->update($validated);

        return back()->with('success', 'Status pengajuan RKA berhasil diperbarui.');
    }

    /**
     * Validasi per-item oleh Waka
     */
    public function saveItemValidation(Request $request, $itemId)
    {
        $item = RkaItem::with('program.submission.periode')->findOrFail($itemId);

        if ($item->program?->submission?->periode?->status === 'selesai') {
            return back()->with('error', 'Periode RKA ini telah diselesaikan (arsip). Data tidak dapat diubah lagi.');
        }

        $validated = $request->validate([
            'keputusan'         => 'required|in:disetujui,disetujui_dengan_catatan,belum_disetujui',
            'catatan'           => 'nullable|string',
            'harga_satuan'      => 'nullable|numeric|min:0',
            'volume'            => 'nullable|integer|min:1',
            'satuan'            => 'nullable|string|max:50',
            'wajib_analisis'    => 'nullable|boolean',
        ]);

        if ($error = $this->validateItemDecisionInput($item, $validated)) {
            return back()->withErrors([$error['field'] => $error['message']]);
        }

        $resolved = $this->prepareItemValidationUpdate($item, $validated);
        $item->update($resolved['attributes']);

        $submission = $item->program?->submission;
        if ($validated['keputusan'] === 'disetujui_dengan_catatan' && $submission && $submission->user_id) {
            // Update status submission ke 'diperiksa' jika masih 'diajukan'
            if ($submission->status === 'diajukan') {
                $submission->update(['status' => 'diperiksa']);
            }

            $goHistori = $submission->status === 'selesai' || !$submission->periode?->isAktif();
            $notifLink = $goHistori ? '/rka/histori' : '/rka/pengajuan';

            if ($resolved['is_modified'] && $resolved['wajib_analisis']) {
                $title = 'Disetujui dengan Catatan (Penyesuaian & Analisis)';
                $message = "Barang '{$item->kebutuhan}' pada kegiatan '{$item->program->nama_program}' disetujui dengan catatan sebanyak {$resolved['new_volume']} {$resolved['new_satuan']} (diubah oleh Waka dari usulan {$resolved['orig_volume']} {$resolved['orig_satuan']}). Catatan: '{$resolved['catatan_text']}'. Anda juga wajib menyertakan analisis penggunaan untuk jumlah yang disetujui tersebut.";
            } elseif ($resolved['is_modified']) {
                $title = 'Disetujui dengan Catatan (Penyesuaian Volume/Satuan)';
                $message = "Barang '{$item->kebutuhan}' pada kegiatan '{$item->program->nama_program}' disetujui dengan catatan sebanyak {$resolved['new_volume']} {$resolved['new_satuan']} (diubah oleh Waka dari usulan {$resolved['orig_volume']} {$resolved['orig_satuan']}). Catatan: '{$resolved['catatan_text']}'.";
            } elseif ($resolved['wajib_analisis']) {
                $title = 'Disetujui dengan Catatan';
                $message = "Barang '{$item->kebutuhan}' pada kegiatan '{$item->program->nama_program}' disetujui dengan catatan ({$resolved['new_volume']} {$resolved['new_satuan']}): '{$resolved['catatan_text']}'. Anda wajib menyertakan analisis penggunaan barang tersebut.";
            } else {
                $title = 'Disetujui dengan Catatan';
                $message = "Barang '{$item->kebutuhan}' pada kegiatan '{$item->program->nama_program}' disetujui dengan catatan ({$resolved['new_volume']} {$resolved['new_satuan']}): '{$resolved['catatan_text']}'.";
            }

            NotifikasiService::kirim(
                $submission->user_id,
                $title,
                $message,
                $notifLink,
                'warning'
            );
        }

        return back()->with('success', "Validasi item '{$item->kebutuhan}' berhasil disimpan!");
    }

    /**
     * Validasi massal seluruh item dalam satu program kegiatan oleh Waka
     */
    public function saveProgramValidation(Request $request, $programId)
    {
        $program = RkaProgram::with(['submission.periode', 'items'])->findOrFail($programId);

        if ($program->submission?->periode?->status === 'selesai') {
            return back()->with('error', 'Periode RKA ini telah diselesaikan (arsip). Data tidak dapat diubah lagi.');
        }

        $validated = $request->validate([
            'items'                  => 'required|array',
            'items.*.id'             => 'required|exists:rka_item,id',
            'items.*.keputusan'      => 'nullable|in:disetujui,disetujui_dengan_catatan,belum_disetujui',
            'items.*.catatan'        => 'nullable|string',
            'items.*.harga_satuan'   => 'nullable|numeric|min:0',
            'items.*.volume'         => 'nullable|integer|min:1',
            'items.*.satuan'         => 'nullable|string|max:50',
            'items.*.wajib_analisis' => 'nullable|boolean',
        ]);

        $itemsMap = collect($validated['items'])->keyBy('id');
        $updatedCount = 0;
        $hasCatatanNotification = false;
        $hasModifiedQtyNotification = false;
        $hasRequiredAnalysisNotification = false;
        $catatanItemsEntries = [];

        foreach ($program->items as $item) {
            if (!$itemsMap->has($item->id)) {
                continue;
            }

            $itemData = $itemsMap->get($item->id);
            $keputusan = $itemData['keputusan'] ?? null;
            if (!$keputusan) {
                continue;
            }

            if ($error = $this->validateItemDecisionInput($item, $itemData, true)) {
                return back()->withErrors([$error['field'] => $error['message']]);
            }

            $resolved = $this->prepareItemValidationUpdate($item, $itemData);
            $item->update($resolved['attributes']);

            $updatedCount++;

            if ($keputusan === 'disetujui_dengan_catatan') {
                $hasCatatanNotification = true;
                if ($resolved['wajib_analisis']) {
                    $hasRequiredAnalysisNotification = true;
                }
                if ($resolved['is_modified']) {
                    $hasModifiedQtyNotification = true;
                    $catatanItemsEntries[] = "{$item->kebutuhan} (disetujui {$resolved['new_volume']} {$resolved['new_satuan']}, diubah Waka dari {$resolved['orig_volume']} {$resolved['orig_satuan']})";
                } else {
                    $catatanItemsEntries[] = "{$item->kebutuhan} ({$resolved['new_volume']} {$resolved['new_satuan']})";
                }
            }
        }

        $submission = $program->submission;
        if ($submission && $submission->status === 'diajukan' && $updatedCount > 0) {
            $submission->update(['status' => 'diperiksa']);
        }

        if ($hasCatatanNotification && $submission && $submission->user_id) {
            $entriesStr = implode(', ', array_slice($catatanItemsEntries, 0, 3));
            if (count($catatanItemsEntries) > 3) {
                $entriesStr .= ' dan ' . (count($catatanItemsEntries) - 3) . ' item lainnya';
            }

            $goHistori = $submission->status === 'selesai' || !$submission->periode?->isAktif();
            $notifLink = $goHistori ? '/rka/histori' : '/rka/pengajuan';
            $menuLabel = $goHistori ? 'Histori Pengajuan RKA' : 'Pengajuan RKA';

            if ($hasModifiedQtyNotification && $hasRequiredAnalysisNotification) {
                $notifMessage = "Terdapat item pada kegiatan '{$program->nama_program}' yang disetujui dengan catatan oleh Waka Sarpras: {$entriesStr}. Harap periksa rincian perubahan volume/satuan serta lengkapi analisis penggunaan yang diminta di menu {$menuLabel}.";
            } elseif ($hasModifiedQtyNotification) {
                $notifMessage = "Terdapat item pada kegiatan '{$program->nama_program}' yang disetujui dengan catatan oleh Waka Sarpras: {$entriesStr}. Silakan periksa rincian perubahan volume/satuan dan catatan di menu {$menuLabel}.";
            } elseif ($hasRequiredAnalysisNotification) {
                $notifMessage = "Terdapat item pada kegiatan '{$program->nama_program}' ({$entriesStr}) yang disetujui dengan catatan. Anda wajib melengkapi analisis penggunaan barang tersebut.";
            } else {
                $notifMessage = "Terdapat item pada kegiatan '{$program->nama_program}' ({$entriesStr}) yang disetujui dengan catatan dari Waka Sarpras. Silakan periksa rincian catatan di menu {$menuLabel}.";
            }

            NotifikasiService::kirim(
                $submission->user_id,
                'Item RKA Disetujui dengan Catatan',
                $notifMessage,
                $notifLink,
                'warning'
            );
        }

        return back()->with('success', "Validasi {$updatedCount} item pada kegiatan '{$program->nama_program}' berhasil disimpan!");
    }

    /**
     * Validasi kelengkapan catatan, perubahan volume/satuan, dan harga satuan sebelum simpan.
     */
    private function validateItemDecisionInput(RkaItem $item, array $itemData, bool $includeItemName = false): ?array
    {
        $keputusan = $itemData['keputusan'] ?? null;
        $catatan = trim((string) ($itemData['catatan'] ?? ''));

        $origVolume = (int) ($item->volume_usulan ?? $item->volume);
        $origSatuan = (string) ($item->satuan_usulan ?? $item->satuan);
        $candidateVolume = isset($itemData['volume']) && $itemData['volume'] !== '' && $itemData['volume'] !== null
            ? (int) $itemData['volume']
            : (int) $item->volume;
        $candidateSatuan = !empty(trim((string) ($itemData['satuan'] ?? '')))
            ? trim((string) $itemData['satuan'])
            : (string) $item->satuan;

        $isModified = $keputusan === 'disetujui_dengan_catatan'
            && ($candidateVolume !== $origVolume || $candidateSatuan !== $origSatuan);

        if ($keputusan === 'belum_disetujui' && $catatan === '') {
            $msg = $includeItemName
                ? "Catatan wajib diisi untuk item \"{$item->kebutuhan}\" dengan keputusan Belum Disetujui."
                : 'Catatan wajib diisi jika keputusan adalah Belum Disetujui.';
            return ['field' => 'catatan', 'message' => $msg];
        }

        if ($keputusan === 'disetujui_dengan_catatan' && $catatan === '' && !$isModified) {
            $msg = $includeItemName
                ? "Catatan atau perubahan volume/satuan wajib diisi untuk item \"{$item->kebutuhan}\" (Disetujui dengan Catatan)."
                : 'Catatan atau perubahan volume/satuan wajib diisi jika keputusan adalah Disetujui dengan Catatan.';
            return ['field' => 'catatan', 'message' => $msg];
        }

        if (in_array($keputusan, ['disetujui', 'disetujui_dengan_catatan'], true)) {
            if (!isset($itemData['harga_satuan']) || $itemData['harga_satuan'] === '' || (float) $itemData['harga_satuan'] < 0) {
                $msg = $includeItemName
                    ? "Harga satuan wajib diisi untuk item \"{$item->kebutuhan}\" yang disetujui."
                    : 'Harga satuan wajib diisi untuk item yang disetujui.';
                return ['field' => 'harga_satuan', 'message' => $msg];
            }
        }

        return null;
    }

    /**
     * Hitung atribut update RkaItem termasuk pelacakan volume/satuan usulan vs keputusan Waka.
     */
    private function prepareItemValidationUpdate(RkaItem $item, array $itemData): array
    {
        $keputusan = $itemData['keputusan'];
        $catatan = trim((string) ($itemData['catatan'] ?? ''));

        $origVolume = (int) ($item->volume_usulan ?? $item->volume);
        $origSatuan = (string) ($item->satuan_usulan ?? $item->satuan);

        if ($keputusan === 'disetujui_dengan_catatan') {
            $newVolume = isset($itemData['volume']) && $itemData['volume'] !== '' && $itemData['volume'] !== null
                ? (int) $itemData['volume']
                : (int) $item->volume;
            $newSatuan = !empty(trim((string) ($itemData['satuan'] ?? '')))
                ? trim((string) $itemData['satuan'])
                : (string) $item->satuan;

            $isModified = ($newVolume !== $origVolume) || ($newSatuan !== $origSatuan);

            if ($catatan === '' && $isModified) {
                $catatan = "Disetujui sebanyak {$newVolume} {$newSatuan} (diubah dari usulan {$origVolume} {$origSatuan}).";
            }

            $volumeUsulan = $isModified ? $origVolume : null;
            $satuanUsulan = $isModified ? $origSatuan : null;
            // Pilihan wajib analisis sepenuhnya mengikuti ceklis Waka
            $wajibAnalisis = filter_var($itemData['wajib_analisis'] ?? false, FILTER_VALIDATE_BOOLEAN);
        } else {
            // Kembalikan ke usulan awal bila status bukan lagi Disetujui dengan Catatan
            $newVolume = $origVolume;
            $newSatuan = $origSatuan;
            $volumeUsulan = null;
            $satuanUsulan = null;
            $isModified = false;
            $wajibAnalisis = false;
        }

        $statusTindakLanjut = match ($keputusan) {
            'disetujui'                => RkaItem::TINDAK_LANJUT_PRIORITAS,
            'disetujui_dengan_catatan' => RkaItem::TINDAK_LANJUT_CATATAN,
            'belum_disetujui'          => RkaItem::TINDAK_LANJUT_BERIKUTNYA,
            default                    => null,
        };

        $hargaSatuan = in_array($keputusan, ['disetujui', 'disetujui_dengan_catatan'], true)
            ? (float) $itemData['harga_satuan']
            : null;
        $totalHarga = $hargaSatuan !== null ? $hargaSatuan * $newVolume : null;

        return [
            'attributes' => [
                'keputusan'            => $keputusan,
                'catatan_penolakan'    => $catatan !== '' ? $catatan : null,
                'catatan'              => $catatan !== '' ? $catatan : null,
                'status_tindak_lanjut' => $statusTindakLanjut,
                'volume'               => $newVolume,
                'satuan'               => $newSatuan,
                'volume_usulan'        => $volumeUsulan,
                'satuan_usulan'        => $satuanUsulan,
                'wajib_analisis'       => $wajibAnalisis,
                'harga_satuan'         => $hargaSatuan,
                'total_harga'          => $totalHarga,
            ],
            'is_modified'    => $isModified,
            'wajib_analisis' => $wajibAnalisis,
            'orig_volume'    => $origVolume,
            'orig_satuan'  => $origSatuan,
            'new_volume'   => $newVolume,
            'new_satuan'   => $newSatuan,
            'catatan_text' => $catatan,
        ];
    }

    /**
     * Selesaikan Peninjauan RKA (status 'selesai')
     */
    public function finishReview(Request $request, $submissionId)
    {
        $submission = RkaSubmission::with(['programs.items', 'user', 'periode'])->findOrFail($submissionId);

        if ($submission->periode?->status === 'selesai') {
            return back()->with('error', 'Periode RKA ini telah diselesaikan (arsip). Data tidak dapat diubah lagi.');
        }

        // Periksa apakah semua item sudah divalidasi
        $unreviewedCount = $submission->programs->flatMap->items->whereNull('keputusan')->count();
        if ($unreviewedCount > 0) {
            return back()->with('error', "Masih ada {$unreviewedCount} item yang belum diberikan keputusan (Disetujui/Disetujui dengan Catatan/Belum Disetujui).");
        }

        // Periksa item 'Disetujui dengan Catatan' yang mewajibkan analisis penggunaan namun belum dilengkapi pengaju
        $pendingAnalysisItems = $submission->programs->flatMap->items
            ->where('keputusan', 'disetujui_dengan_catatan')
            ->filter(fn($it) => (bool) $it->wajib_analisis && empty(trim($it->analisis_penggunaan ?? '')));

        if ($pendingAnalysisItems->count() > 0) {
            $itemNames = $pendingAnalysisItems->pluck('kebutuhan')->take(3)->implode(', ');
            $more = $pendingAnalysisItems->count() > 3 ? ' dan lainnya' : '';
            return back()->with('error', "Terdapat {$pendingAnalysisItems->count()} item 'Disetujui dengan Catatan' ({$itemNames}{$more}) yang belum dilengkapi analisis penggunaan oleh pengaju. Pengaju harus menyertakan analisis penggunaan terlebih dahulu sebelum peninjauan dapat diselesaikan.");
        }

        $validated = $request->validate([
            'catatan_waka' => 'nullable|string',
        ]);

        $submission->update([
            'status'          => 'selesai',
            'catatan_waka'    => $validated['catatan_waka'] ?? $submission->catatan_waka,
            'tanggal_selesai' => now(),
        ]);

        // Kunci seluruh program agar usulan yang sudah selesai ditinjau tidak berubah lagi oleh pengaju
        $submission->programs()->update(['dikunci_pengaju' => true]);

        // Kirim notifikasi ke pengaju bahwa peninjauan selesai dan PDF keputusan siap diunduh
        if ($submission->user_id) {
            NotifikasiService::kirim(
                $submission->user_id,
                'Peninjauan RKA Selesai',
                "Pengajuan RKA TA {$submission->tahun_anggaran} Anda telah selesai ditinjau oleh Waka Sarpras. Surat Keputusan resmi kini dapat diunduh di menu Histori Pengajuan RKA.",
                '/rka/histori',
                'success'
            );
        }

        return back()->with('success', 'Peninjauan RKA berhasil diselesaikan! Surat Keputusan resmi kini telah tersedia bagi pengaju.');
    }

    /**
     * Export PDF untuk Waka (berisi daftar rincian dan harga lengkap)
     */
    public function exportPdf($submissionId)
    {
        $user = auth()->user();
        if (!$user || (!$user->isWaka() && !$user->isAdmin() && !$user->isOperator() && !in_array($user->role, ['sarpras', 'kepsek']))) {
            abort(403, 'Akses terbatas untuk Waka Sarpras dan Operator ARKAS.');
        }

        $submission = RkaSubmission::with(['user', 'programKeahlian', 'periode', 'programs.items'])
            ->findOrFail($submissionId);

        $pdf = Pdf::loadView('exports.rka-waka-pdf', [
            'submission' => $submission,
        ])->setPaper('a4', 'landscape');

        $unitSanitized = str_replace([' ', '/', '\\'], '-', $submission->unit_name);

        return $pdf->download("Laporan-RKA-Waka-{$submission->tahun_anggaran}-{$unitSanitized}.pdf");
    }

    /**
     * Export Excel untuk Waka
     */
    public function exportExcel($submissionId)
    {
        $user = auth()->user();
        if (!$user || (!$user->isWaka() && !$user->isAdmin() && !$user->isOperator() && !in_array($user->role, ['sarpras', 'kepsek']))) {
            abort(403, 'Akses terbatas untuk Waka Sarpras dan Operator ARKAS.');
        }

        $submission = RkaSubmission::with(['user', 'programKeahlian', 'periode', 'programs.items'])
            ->findOrFail($submissionId);

        $unitSanitized = str_replace([' ', '/', '\\'], '-', $submission->unit_name);

        return Excel::download(
            new RkaSubmissionExport($submission),
            "Laporan-RKA-TA{$submission->tahun_anggaran}-{$unitSanitized}.xlsx"
        );
    }
}
