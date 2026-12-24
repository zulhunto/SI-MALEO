<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\AsetController;
use App\Http\Controllers\RuanganController;
use App\Http\Controllers\PeminjamanController;
use App\Http\Controllers\PemeliharaanController;
use App\Http\Controllers\DistribusiController;
use App\Http\Controllers\LaporanKerusakanController;
use App\Http\Controllers\ManajemenUserController;
use App\Http\Controllers\LogAktivitasController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\RkaSubmissionController;
use App\Http\Controllers\WakaRkaController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\AnggaranPemeliharaanController;
use App\Http\Controllers\PengeluaranBhpController;
use App\Http\Controllers\BackupRestoreController;
use App\Http\Controllers\VerifikasiWakaController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    $ruangans = \App\Models\Ruangan::take(6)->get()->map(function ($r) {
        return [
            'jenis' => 'ruangan',
            'nama' => $r->nama_ruangan,
            'foto' => $r->foto ? asset('storage/' . $r->foto) : '/storage/ruangan/lab-komputer-1.jpg',
            'status' => strtolower($r->status ?? 'tersedia'),
            'kapasitas' => $r->kapasitas,
            'lokasi' => $r->lantai ?? '-',
            'fasilitas' => $r->fasilitas ? (is_array($r->fasilitas) ? $r->fasilitas : explode(',', $r->fasilitas)) : [],
        ];
    });

    $totalAset = \App\Models\Aset::count();
    $asetTersedia = \App\Models\Aset::where(function ($q) {
        $q->where('status', 'tersedia')
            ->orWhere('status', 'Tersedia')
            ->orWhereNull('status');
    })->count();
    $totalRuangan = \App\Models\Ruangan::count();

    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => false,
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
        'ruangansProp' => $ruangans,
        'stats' => [
            'totalAset' => $totalAset,
            'asetTersedia' => $asetTersedia,
            'totalRuangan' => $totalRuangan,
            'modul' => 6,
            'digital' => '100%',
        ],
    ]);
})->name('welcome');

use App\Http\Controllers\LaporanController;

Route::get('/aset', function () {
    $ruangans = \App\Models\Ruangan::all()->map(function ($r) {
        return [
            'jenis' => 'ruangan',
            'nama' => $r->nama_ruangan,
            'foto' => $r->foto ? asset('storage/' . $r->foto) : '/placeholder-room.jpg',
            'status' => strtolower($r->status ?? 'tersedia'),
            'kapasitas' => $r->kapasitas,
            'fasilitas' => $r->fasilitas ? (is_array($r->fasilitas) ? $r->fasilitas : explode(',', $r->fasilitas)) : [],
        ];
    });

    $barangs = \App\Models\Aset::all()->map(function ($a) {
        return [
            'jenis' => 'barang',
            'nama' => $a->nama_aset,
            'foto' => $a->dokumentasi_url ?? '/placeholder-item.jpg',
            'status' => strtolower($a->status ?? 'tersedia'),
            'kategori' => $a->kategori,
            'spesifikasi' => $a->spesifikasi ? [$a->spesifikasi] : [],
        ];
    });

    return Inertia::render('Aset', [
        'canLogin' => Route::has('login'),
        'canRegister' => false,
        'itemsProp' => $ruangans->concat($barangs),
    ]);
})->name('aset');

Route::get('/kontak', function () {
    return redirect()->route('welcome');
})->name('kontak');

Route::get('/panduan', function () {
    return Inertia::render('Panduan', [
        'canLogin' => Route::has('login'),
        'canRegister' => false,
    ]);
})->name('panduan');

// Verifikasi Tanda Tangan Digital Pengeluaran BHP (Akses Publik via Scan QR)
Route::get('/verifikasi-ttd/{kode}', [PengeluaranBhpController::class, 'verifikasiTtd'])->name('verifikasi-ttd');
Route::get('/verifikasi/ttd/{kode}', [PengeluaranBhpController::class, 'verifikasiTtd']);

// Verifikasi Tanda Tangan Digital Distribusi Aset (Akses Publik via Scan QR)
Route::get('/verifikasi-distribusi/{kode}', [DistribusiController::class, 'verifikasiTtd'])->name('verifikasi-distribusi');
Route::get('/verifikasi-ttd/distribusi/{kode}', [DistribusiController::class, 'verifikasiTtd']);

// Verifikasi Tanda Tangan Digital Mutasi Aset (Akses Publik via Scan QR)
Route::get('/verifikasi-mutasi/{kode}', [\App\Http\Controllers\MutasiAsetController::class, 'verifikasiTtd'])->name('verifikasi-mutasi');
Route::get('/verifikasi-ttd/mutasi/{kode}', [\App\Http\Controllers\MutasiAsetController::class, 'verifikasiTtd']);

// Verifikasi Tanda Tangan Digital Resmi Waka Sarpras (Akses Publik via Scan QR)
Route::get('/verifikasi-waka/{jenis}/{kode?}', [VerifikasiWakaController::class, 'show'])->name('verifikasi-waka');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Pengaturan Sistem
    Route::get('/pengaturan-sistem', [\App\Http\Controllers\PengaturanController::class, 'edit'])->name('pengaturan.sistem');
    Route::post('/pengaturan-sistem', [\App\Http\Controllers\PengaturanController::class, 'update'])->name('pengaturan.sistem.update');
    Route::post('/pengaturan-sistem/fix-storage', [\App\Http\Controllers\PengaturanController::class, 'fixStorage'])->name('pengaturan.sistem.fix-storage');

    Route::get('/inventaris', function () {
        $user = auth()->user();
        if ($user && $user->role === 'operator' && !$user->canAccessMenu('inventaris_modal') && $user->canAccessMenu('inventaris_habis_pakai')) {
            return redirect()->route('inventaris.habis-pakai');
        }
        return redirect()->route('inventaris.modal');
    })->name('inventaris.index');
    Route::get('/inventaris/modal', [AsetController::class, 'indexModal'])->name('inventaris.modal');
    Route::post('/inventaris/modal/{id}/tambah-unit', [AsetController::class, 'tambahUnitModal'])->name('inventaris.modal.tambah-unit');

    // Barang Habis Pakai
    Route::get('/inventaris/habis-pakai', [AsetController::class, 'indexHabisPakai'])->name('inventaris.habis-pakai');
    Route::post('/inventaris/habis-pakai/{id}/tambah-stok', [AsetController::class, 'tambahStokBhp'])->name('inventaris.habis-pakai.tambah-stok');

    Route::get('/inventaris/export', [AsetController::class, 'export'])->name('inventaris.export');
    Route::get('/inventaris/qrcode', [AsetController::class, 'qrcode'])->name('inventaris.qrcode');
    Route::get('/inventaris/import', [AsetController::class, 'import'])->name('inventaris.import');
    Route::post('/inventaris/import/inspect', [AsetController::class, 'importInspect'])->name('inventaris.import.inspect');
    Route::post('/inventaris/import', [AsetController::class, 'importStore'])->name('inventaris.import.store');
    Route::get('/inventaris/import/status/{id}', [AsetController::class, 'importStatus'])->name('inventaris.import.status');
    Route::get('/inventaris/import/template', [AsetController::class, 'downloadTemplate'])->name('inventaris.import.template');
    Route::get('/inventaris/import/failed-log/{id}', [AsetController::class, 'downloadFailedLog'])->name('inventaris.import.failed-log');
    Route::get('/inventaris/create', [AsetController::class, 'create'])->name('inventaris.create');
    Route::post('/inventaris', [AsetController::class, 'store'])->name('inventaris.store');
    Route::get('/inventaris/modal/rincian', [AsetController::class, 'rincian'])->name('inventaris.rincian');
    Route::get('/inventaris/{id}', [AsetController::class, 'show'])->name('inventaris.detail');
    Route::get('/inventaris/{id}/edit', [AsetController::class, 'edit'])->name('inventaris.edit');
    Route::put('/inventaris/{id}', [AsetController::class, 'update'])->name('inventaris.update');
    Route::delete('/inventaris/{id}', [AsetController::class, 'destroy'])->name('inventaris.destroy');
    Route::post('/inventaris/penghapusan', [\App\Http\Controllers\PenghapusanAsetController::class, 'ajukan'])->name('inventaris.penghapusan.ajukan');

    // Mutasi Aset
    Route::prefix('mutasi')->name('mutasi.')->group(function () {
        Route::get('/export-pdf', [\App\Http\Controllers\MutasiAsetController::class, 'exportPdf'])->name('export-pdf');
        Route::get('/{id}/print', [\App\Http\Controllers\MutasiAsetController::class, 'printBast'])->name('print');
        Route::get('/{id}/export-bast', [\App\Http\Controllers\MutasiAsetController::class, 'exportBastPdf'])->name('export-bast');
        Route::post('/{id}/ttd', [\App\Http\Controllers\MutasiAsetController::class, 'simpanTtd'])->name('ttd');
        Route::get('/', [\App\Http\Controllers\MutasiAsetController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\MutasiAsetController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\MutasiAsetController::class, 'store'])->name('store');
        Route::get('/{id}', [\App\Http\Controllers\MutasiAsetController::class, 'show'])->name('show');
        Route::post('/{id}/approve', [\App\Http\Controllers\MutasiAsetController::class, 'approve'])->name('approve');
        Route::post('/{id}/reject', [\App\Http\Controllers\MutasiAsetController::class, 'reject'])->name('reject');
        Route::get('/{id}/edit', [\App\Http\Controllers\MutasiAsetController::class, 'edit'])->name('edit');
        Route::put('/{id}', [\App\Http\Controllers\MutasiAsetController::class, 'update'])->name('update');
        Route::delete('/{id}', [\App\Http\Controllers\MutasiAsetController::class, 'destroy'])->name('destroy');
    });

    // Ruangan
    Route::get('/ruangan', [RuanganController::class, 'index'])->name('ruangan.index');
    Route::get('/ruangan/export', [RuanganController::class, 'export'])->name('ruangan.export');
    Route::get('/ruangan/create', [RuanganController::class, 'create'])->name('ruangan.create');
    Route::post('/ruangan', [RuanganController::class, 'store'])->name('ruangan.store');
    Route::get('/ruangan/{id}', [RuanganController::class, 'show'])->name('ruangan.detail');
    Route::get('/ruangan/{id}/edit', [RuanganController::class, 'edit'])->name('ruangan.edit');
    Route::put('/ruangan/{id}', [RuanganController::class, 'update'])->name('ruangan.update');
    Route::delete('/ruangan/{id}', [RuanganController::class, 'destroy'])->name('ruangan.destroy');

    // Distribusi Aset
    Route::get('/distribusi', [DistribusiController::class, 'index'])->name('distribusi.index');
    Route::get('/distribusi/create', [DistribusiController::class, 'create'])->name('distribusi.create');
    Route::post('/distribusi', [DistribusiController::class, 'store'])->name('distribusi.store');
    Route::post('/distribusi/{id}/ttd', [DistribusiController::class, 'simpanTtd'])->name('distribusi.ttd');
    Route::get('/distribusi/export-pdf', [DistribusiController::class, 'exportRekapPdf'])->name('distribusi.export-rekap-pdf');
    Route::get('/distribusi/{id}', [DistribusiController::class, 'show'])->name('distribusi.show');
    Route::get('/distribusi/{id}/export', [DistribusiController::class, 'exportPdf'])->name('distribusi.export');
    Route::get('/distribusi/{id}/print', [DistribusiController::class, 'printBast'])->name('distribusi.print');

    // Pemeliharaan Aset
    Route::get('/pemeliharaan', [PemeliharaanController::class, 'index'])->name('pemeliharaan.index');
    Route::get('/pemeliharaan/export', [PemeliharaanController::class, 'export'])->name('pemeliharaan.export');
    Route::get('/pemeliharaan/create', [PemeliharaanController::class, 'create'])->name('pemeliharaan.create');
    Route::post('/pemeliharaan', [PemeliharaanController::class, 'store'])->name('pemeliharaan.store');
    Route::get('/pemeliharaan/{id}', [PemeliharaanController::class, 'show'])->name('pemeliharaan.detail');
    Route::get('/pemeliharaan/{id}/edit', [PemeliharaanController::class, 'edit'])->name('pemeliharaan.edit');
    Route::put('/pemeliharaan/{id}', [PemeliharaanController::class, 'update'])->name('pemeliharaan.update');
    Route::delete('/pemeliharaan/{id}', [PemeliharaanController::class, 'destroy'])->name('pemeliharaan.destroy');

    // Peminjaman
    Route::get('/scan/lookup', [PeminjamanController::class, 'scanLookup'])->name('scan.lookup');
    Route::get('/peminjaman/export-pdf', [PeminjamanController::class, 'exportPdf'])->name('peminjaman.export-pdf');
    Route::get('/peminjaman', [PeminjamanController::class, 'index'])->name('peminjaman.index');
    Route::get('/peminjaman/create', [PeminjamanController::class, 'create'])->name('peminjaman.create');
    Route::post('/peminjaman', [PeminjamanController::class, 'store'])->name('peminjaman.store');
    Route::get('/peminjaman/validasi', [PeminjamanController::class, 'validasi'])->name('peminjaman.validasi');
    Route::get('/peminjaman/{id}', [PeminjamanController::class, 'show'])->name('peminjaman.detail');
    Route::put('/peminjaman/{id}', [PeminjamanController::class, 'update'])->name('peminjaman.update');
    Route::post('/peminjaman/{id}/pengembalian', [PeminjamanController::class, 'validasiPengembalian'])->name('peminjaman.pengembalian');
    Route::post('/peminjaman/{id}/teruskan-laporan', [PeminjamanController::class, 'teruskanKeLaporan'])->name('peminjaman.teruskan-laporan');
    Route::post('/peminjaman/{id}/aktifkan-booking', [PeminjamanController::class, 'aktifkanBooking'])->name('peminjaman.aktifkan-booking');
    Route::post('/peminjaman/{id}/batalkan-booking', [PeminjamanController::class, 'batalkanBooking'])->name('peminjaman.batalkan-booking');
    Route::post('/peminjaman/{id}/update-booking', [PeminjamanController::class, 'updateBooking'])->name('peminjaman.update-booking');

    // Laporan Kerusakan
    Route::get('/laporan-kerusakan', [LaporanKerusakanController::class, 'index'])->name('laporan.kerusakan.index');
    Route::get('/laporan-kerusakan/create', [LaporanKerusakanController::class, 'create'])->name('laporan.kerusakan.create');
    Route::get('/lapor-kerusakan', [LaporanKerusakanController::class, 'create'])->name('lapor.kerusakan.general');
    Route::get('/riwayat-laporan', [LaporanKerusakanController::class, 'riwayatPelapor'])->name('riwayat.laporan');
    Route::get('/riwayat-laporan-kerusakan', [LaporanKerusakanController::class, 'riwayatPelapor'])->name('riwayat.laporan-kerusakan');
    Route::post('/laporan-kerusakan', [LaporanKerusakanController::class, 'store'])->name('laporan.kerusakan.store');
    Route::patch('/laporan-kerusakan/{id}', [LaporanKerusakanController::class, 'update'])->name('laporan.kerusakan.update');

    // Laporan
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/kib', [LaporanController::class, 'kib'])->name('laporan.kib');
    Route::get('/laporan/kir', [LaporanController::class, 'kir'])->name('laporan.kir');
    Route::get('/laporan/rekapitulasi', [LaporanController::class, 'rekapitulasi'])->name('laporan.rekapitulasi');
    Route::get('/laporan/pengeluaran-bhp', [LaporanController::class, 'pengeluaranBhp'])->name('laporan.pengeluaran-bhp');
    Route::get('/laporan/pengeluaran-bhp/export-pdf', [LaporanController::class, 'pengeluaranBhpPdf'])->name('laporan.pengeluaran-bhp.exportPdf');
    Route::get('/laporan/pengeluaran-bhp/export-excel', [LaporanController::class, 'pengeluaranBhpExcel'])->name('laporan.pengeluaran-bhp.exportExcel');
    Route::get('/laporan/penerimaan-bhp', [LaporanController::class, 'penerimaanBhp'])->name('laporan.penerimaan-bhp');
    Route::get('/laporan/penerimaan-bhp/export-pdf', [LaporanController::class, 'penerimaanBhpPdf'])->name('laporan.penerimaan-bhp.exportPdf');
    Route::get('/laporan/penerimaan-bhp/export-excel', [LaporanController::class, 'penerimaanBhpExcel'])->name('laporan.penerimaan-bhp.exportExcel');
    Route::get('/laporan/berita-acara', [LaporanController::class, 'beritaAcara'])->name('laporan.berita-acara');
    Route::get('/laporan/berita-acara/cetak', [LaporanController::class, 'beritaAcaraPrint'])->name('laporan.berita-acara.print');
    Route::get('/laporan/berita-acara/pdf', [LaporanController::class, 'beritaAcaraPdf'])->name('laporan.berita-acara.pdf');

    // Alias Pengeluaran & Penerimaan BHP
    Route::redirect('/pengeluaran-bhp', '/operator/pengeluaran-bhp');
    Route::get('/pengeluaran-bhp/{id}/print', [PengeluaranBhpController::class, 'printBast'])->name('pengeluaran-bhp.print.direct');
    Route::redirect('/penerimaan-bhp', '/operator/penerimaan-bhp');
    Route::redirect('/penerimaan-bhp/export-pdf', '/operator/penerimaan-bhp/export-pdf');
    Route::redirect('/penerimaan-bhp/export-excel', '/operator/penerimaan-bhp/export-excel');

    // Manajemen User
    Route::get('/user', [ManajemenUserController::class, 'index'])->name('user.index');
    Route::get('/user/create', [ManajemenUserController::class, 'create'])->name('user.create');
    Route::post('/user', [ManajemenUserController::class, 'store'])->name('user.store');
    Route::get('/user/{id}/edit', [ManajemenUserController::class, 'edit'])->name('user.edit');
    Route::put('/user/{id}', [ManajemenUserController::class, 'update'])->name('user.update');
    Route::patch('/user/{id}/toggle-status', [ManajemenUserController::class, 'toggleStatus'])->name('user.toggle-status');
    Route::delete('/user/{id}', [ManajemenUserController::class, 'destroy'])->name('user.destroy');

    // Tipe User
    Route::resource('tipe-user', \App\Http\Controllers\TipeUserController::class)->except(['show']);

    // Data Master (Khusus Admin)
    Route::prefix('data-master')->name('master.')->group(function () {
        Route::get('/', [\App\Http\Controllers\DataMasterController::class, 'index'])->name('index');
        Route::post('/guru', [\App\Http\Controllers\DataMasterController::class, 'storeGuru'])->name('guru.store');
        Route::put('/guru/{id}', [\App\Http\Controllers\DataMasterController::class, 'updateGuru'])->name('guru.update');
        Route::delete('/guru/{id}', [\App\Http\Controllers\DataMasterController::class, 'destroyGuru'])->name('guru.destroy');
        Route::post('/guru/import', [\App\Http\Controllers\DataMasterController::class, 'importGuru'])->name('guru.import');
        Route::get('/guru/template', [\App\Http\Controllers\DataMasterController::class, 'templateGuru'])->name('guru.template');

        Route::post('/program-keahlian', [\App\Http\Controllers\DataMasterController::class, 'storeProgramKeahlian'])->name('program-keahlian.store');
        Route::put('/program-keahlian/{id}', [\App\Http\Controllers\DataMasterController::class, 'updateProgramKeahlian'])->name('program-keahlian.update');
        Route::delete('/program-keahlian/{id}', [\App\Http\Controllers\DataMasterController::class, 'destroyProgramKeahlian'])->name('program-keahlian.destroy');

        Route::post('/ruangan', [\App\Http\Controllers\DataMasterController::class, 'storeRuangan'])->name('ruangan.store');
        Route::put('/ruangan/{id}', [\App\Http\Controllers\DataMasterController::class, 'updateRuangan'])->name('ruangan.update');
        Route::delete('/ruangan/{id}', [\App\Http\Controllers\DataMasterController::class, 'destroyRuangan'])->name('ruangan.destroy');
    });

    // Notifikasi
    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::match(['post', 'patch'], '/notifikasi/{id}/read', [NotifikasiController::class, 'markAsRead'])->name('notifikasi.read');
    Route::post('/notifikasi/read-all', [NotifikasiController::class, 'markAllAsRead'])->name('notifikasi.readAll');

    // RKA Submission (Kaprog & Koordinator Mapel)
    Route::prefix('rka')->name('rka.')->group(function () {
        Route::get('/pengajuan', [RkaSubmissionController::class, 'index'])->name('pengajuan');
        Route::get('/template-doc', [RkaSubmissionController::class, 'downloadTemplateDoc'])->name('templateDoc');
        Route::get('/program/create', [RkaSubmissionController::class, 'createProgram'])->name('program.create');
        Route::get('/program/{id}/edit', [RkaSubmissionController::class, 'editProgram'])->name('program.edit');
        Route::post('/program', [RkaSubmissionController::class, 'saveProgram'])->name('saveProgram');
        Route::delete('/program/{id}', [RkaSubmissionController::class, 'deleteProgram'])->name('deleteProgram');
        Route::post('/submit/{id}', [RkaSubmissionController::class, 'submitRka'])->name('submit');
        Route::post('/item/{id}/analisis', [RkaSubmissionController::class, 'updateItemAnalisis'])->name('item.analisis');
        Route::get('/histori', [RkaSubmissionController::class, 'histori'])->name('histori');
        Route::get('/pdf-keputusan/{id}', [RkaSubmissionController::class, 'downloadDecisionPdf'])->name('pdfKeputusan');
        Route::get('/pdf-alokasi/{id}', [RkaSubmissionController::class, 'downloadAlokasiPdf'])->name('pdfAlokasi');
        Route::get('/{id}/export-pdf', [WakaRkaController::class, 'exportPdf'])->name('exportPdf');
        Route::get('/{id}/export-excel', [WakaRkaController::class, 'exportExcel'])->name('exportExcel');
    });

    // Log Aktivitas
    Route::get('/log-aktivitas', [LogAktivitasController::class, 'index'])->name('log.index');

    Route::prefix('backup-restore')->name('backup.')->group(function () {
        Route::get('/', [BackupRestoreController::class, 'index'])->name('index');
        Route::post('/create', [BackupRestoreController::class, 'store'])->name('store');
        Route::get('/download/{filename}', [BackupRestoreController::class, 'download'])->name('download');
        Route::post('/restore', [BackupRestoreController::class, 'restore'])->name('restore');
        Route::post('/reset', [BackupRestoreController::class, 'resetDatabase'])->name('reset');
        Route::delete('/{filename}', [BackupRestoreController::class, 'destroy'])->name('destroy');
    });

    // Modul User Umum (role: user)
    Route::get('/pinjam-aset', [PeminjamanController::class, 'create'])->name('user.pinjam.aset');
    Route::get('/pinjam-ruangan', [PeminjamanController::class, 'create'])->name('user.pinjam.ruangan');
    Route::get('/riwayat-peminjaman', [PeminjamanController::class, 'riwayat'])->name('user.riwayat.peminjaman');

    // Modul Guru (role: guru)
    Route::prefix('guru')->name('guru.')->group(function () {
        Route::get('/peminjaman', [PeminjamanController::class, 'create'])->name('peminjaman');
        Route::get('/riwayat-peminjaman', [PeminjamanController::class, 'riwayat'])->name('riwayat.peminjaman');
        Route::get('/lapor-kerusakan', [LaporanKerusakanController::class, 'create'])->name('lapor.kerusakan');
        Route::get('/riwayat-laporan', [LaporanKerusakanController::class, 'riwayatPelapor'])->name('riwayat.laporan');
        Route::get('/riwayat-laporan-kerusakan', [LaporanKerusakanController::class, 'riwayatPelapor']);
    });

    // Modul Program Keahlian / PJ
    Route::prefix('program-keahlian')->name('program-keahlian.')->group(function () {
        Route::get('/inventaris/modal', [AsetController::class, 'indexModal'])->name('inventaris.modal');
        Route::get('/inventaris/habis-pakai', [AsetController::class, 'indexHabisPakai'])->name('inventaris.habis-pakai');
        Route::get('/lapor-kerusakan', [LaporanKerusakanController::class, 'create'])->name('lapor.kerusakan');
        Route::get('/riwayat-laporan', [LaporanKerusakanController::class, 'riwayatPelapor'])->name('riwayat.laporan');
        Route::get('/riwayat-laporan-kerusakan', [LaporanKerusakanController::class, 'riwayatPelapor']);
    });

    // Modul Waka
    Route::prefix('waka')->name('waka.')->group(function () {
        // Waka RKA
        Route::get('/rka', [WakaRkaController::class, 'index'])->name('rka.index');
        Route::get('/rka/histori', [WakaRkaController::class, 'histori'])->name('rka.histori');
        Route::get('/rka/histori/{id}', [WakaRkaController::class, 'detailHistori'])->name('rka.histori.detail');
        Route::post('/rka/periode', [WakaRkaController::class, 'storePeriode'])->name('rka.periode.store');
        Route::patch('/rka/periode/{id}/toggle', [WakaRkaController::class, 'togglePeriode'])->name('rka.periode.toggle');
        Route::patch('/rka/periode/{id}/extend', [WakaRkaController::class, 'extendPeriode'])->name('rka.periode.extend');
        Route::patch('/rka/periode/{id}/finish', [WakaRkaController::class, 'finishPeriode'])->name('rka.periode.finish');
        Route::get('/rka/{id}/review', [WakaRkaController::class, 'review'])->name('rka.review');
        Route::post('/rka/{id}/status', [WakaRkaController::class, 'updateStatus'])->name('rka.status.update');
        Route::post('/rka/item/{id}/validate', [WakaRkaController::class, 'saveItemValidation'])->name('rka.item.validate');
        Route::post('/rka/program/{id}/validate', [WakaRkaController::class, 'saveProgramValidation'])->name('rka.program.validate');
        Route::post('/rka/{id}/finish', [WakaRkaController::class, 'finishReview'])->name('rka.finish');
        Route::get('/rka/{id}/export-pdf', [WakaRkaController::class, 'exportPdf'])->name('rka.exportPdf');
        Route::get('/rka/{id}/export-excel', [WakaRkaController::class, 'exportExcel'])->name('rka.exportExcel');

        // Waka Anggaran Pemeliharaan
        Route::get('/anggaran-pemeliharaan', [AnggaranPemeliharaanController::class, 'index'])->name('anggaran-pemeliharaan.index');
        Route::get('/anggaran-pemeliharaan/export-pdf', [AnggaranPemeliharaanController::class, 'exportPdf'])->name('anggaran-pemeliharaan.exportPdf');
        Route::get('/anggaran-pemeliharaan/export-excel', [AnggaranPemeliharaanController::class, 'exportExcel'])->name('anggaran-pemeliharaan.exportExcel');

        // Waka Penghapusan Aset
        Route::get('/penghapusan-aset', [\App\Http\Controllers\PenghapusanAsetController::class, 'indexWaka'])->name('penghapusan.index');
        Route::post('/penghapusan-aset', [\App\Http\Controllers\PenghapusanAsetController::class, 'store'])->name('penghapusan.store');
        Route::post('/penghapusan-aset/{id}/approve', [\App\Http\Controllers\PenghapusanAsetController::class, 'approve'])->name('penghapusan.approve');
        Route::post('/penghapusan-aset/{id}/reject', [\App\Http\Controllers\PenghapusanAsetController::class, 'reject'])->name('penghapusan.reject');
        Route::get('/penghapusan-aset/export', [\App\Http\Controllers\PenghapusanAsetController::class, 'exportPdf'])->name('penghapusan.export');
        Route::get('/penghapusan-aset/{id}/bast-pdf', [\App\Http\Controllers\PenghapusanAsetController::class, 'exportBastPdf'])->name('penghapusan.bastPdf');
    });

    // Modul Operator
    Route::prefix('operator')->name('operator.')->group(function () {
        // Operator RKA Kertas Kerja
        Route::get('/rka', [\App\Http\Controllers\OperatorRkaController::class, 'index'])->name('rka.index');
        Route::get('/rka/periode/{id}', [\App\Http\Controllers\OperatorRkaController::class, 'unitList'])->name('rka.unitList');
        Route::get('/rka/submission/{id}/kertas-kerja', [\App\Http\Controllers\OperatorRkaController::class, 'kertasKerja'])->name('rka.kertasKerja');
        Route::post('/rka/submission/{id}/finalisasi', [\App\Http\Controllers\OperatorRkaController::class, 'finalisasi'])->name('rka.finalisasi');
        Route::post('/rka/submission/{id}/buka-kunci', [\App\Http\Controllers\OperatorRkaController::class, 'bukaKunciFinalisasi'])->name('rka.bukaKunci');
        Route::get('/rka/submission/{id}/export-pdf', [\App\Http\Controllers\OperatorRkaController::class, 'exportPdf'])->name('rka.exportPdf');
        Route::get('/rka/submission/{id}/export-excel', [\App\Http\Controllers\OperatorRkaController::class, 'exportExcel'])->name('rka.exportExcel');
        Route::put('/rka/item/{id}', [\App\Http\Controllers\OperatorRkaController::class, 'updateItem'])->name('rka.updateItem');
        Route::put('/rka/program/{id}/waktu', [\App\Http\Controllers\OperatorRkaController::class, 'updateProgramWaktu'])->name('rka.updateProgramWaktu');
        Route::post('/rka/submission/{id}/batch-update', [\App\Http\Controllers\OperatorRkaController::class, 'batchUpdate'])->name('rka.batchUpdate');

        // Aliases / Compatibility with old URLs
        Route::get('/rka/{id}/kertas-kerja', function ($id) {
            if (\App\Models\RkaSubmission::where('id', $id)->exists()) {
                return redirect()->route('operator.rka.kertasKerja', $id);
            }
            return redirect()->route('operator.rka.unitList', $id);
        });
        Route::post('/rka/{id}/batch-update', [\App\Http\Controllers\OperatorRkaController::class, 'batchUpdate']);
        Route::post('/rka/{id}/finalisasi', [\App\Http\Controllers\OperatorRkaController::class, 'finalisasi']);
        Route::post('/rka/{id}/buka-kunci', [\App\Http\Controllers\OperatorRkaController::class, 'bukaKunciFinalisasi']);
        Route::get('/rka/{id}/export-pdf', [\App\Http\Controllers\OperatorRkaController::class, 'exportPdf']);
        Route::get('/rka/{id}/export-excel', [\App\Http\Controllers\OperatorRkaController::class, 'exportExcel']);

        // Operator Anggaran Pemeliharaan
        Route::get('/anggaran-pemeliharaan', [AnggaranPemeliharaanController::class, 'index'])->name('anggaran-pemeliharaan.index');
        Route::get('/anggaran-pemeliharaan/export-pdf', [AnggaranPemeliharaanController::class, 'exportPdf'])->name('anggaran-pemeliharaan.exportPdf');
        Route::get('/anggaran-pemeliharaan/export-excel', [AnggaranPemeliharaanController::class, 'exportExcel'])->name('anggaran-pemeliharaan.exportExcel');
        Route::post('/anggaran-pemeliharaan', [AnggaranPemeliharaanController::class, 'store'])->name('anggaran-pemeliharaan.store');
        Route::put('/anggaran-pemeliharaan/{id}', [AnggaranPemeliharaanController::class, 'update'])->name('anggaran-pemeliharaan.update');
        Route::delete('/anggaran-pemeliharaan/{id}', [AnggaranPemeliharaanController::class, 'destroy'])->name('anggaran-pemeliharaan.destroy');

        // Operator Catatan Penerimaan & Restock Barang Habis Pakai
        Route::get('/penerimaan-bhp', [\App\Http\Controllers\HistoriPenerimaanBhpController::class, 'index'])->name('penerimaan-bhp.index');
        Route::get('/penerimaan-bhp/export-pdf', [\App\Http\Controllers\HistoriPenerimaanBhpController::class, 'exportPdf'])->name('penerimaan-bhp.exportPdf');
        Route::get('/penerimaan-bhp/export-excel', [\App\Http\Controllers\HistoriPenerimaanBhpController::class, 'exportExcel'])->name('penerimaan-bhp.exportExcel');

        // Operator Catatan Pengeluaran Barang Habis Pakai
        Route::get('/pengeluaran-bhp', [PengeluaranBhpController::class, 'index'])->name('pengeluaran-bhp.index');
        Route::get('/pengeluaran-bhp/laporan', [PengeluaranBhpController::class, 'laporan'])->name('pengeluaran-bhp.laporan');
        Route::get('/pengeluaran-bhp/{id}/print', [PengeluaranBhpController::class, 'printBast'])->name('pengeluaran-bhp.print');
        Route::post('/pengeluaran-bhp', [PengeluaranBhpController::class, 'store'])->name('pengeluaran-bhp.store');
        Route::put('/pengeluaran-bhp/{id}', [PengeluaranBhpController::class, 'update'])->name('pengeluaran-bhp.update');
        Route::post('/pengeluaran-bhp/{id}/ttd', [PengeluaranBhpController::class, 'simpanTtd'])->name('pengeluaran-bhp.ttd');
        Route::delete('/pengeluaran-bhp/{id}', [PengeluaranBhpController::class, 'destroy'])->name('pengeluaran-bhp.destroy');
        Route::get('/pengeluaran-bhp/export-pdf', [PengeluaranBhpController::class, 'exportPdf'])->name('pengeluaran-bhp.exportPdf');
        Route::get('/pengeluaran-bhp/export-excel', [PengeluaranBhpController::class, 'exportExcel'])->name('pengeluaran-bhp.exportExcel');
    });

    // Modul Kepala Sekolah (Diarahkan langsung ke Pusat Laporan)
    Route::prefix('kepsek')->name('kepsek.')->group(function () {
        Route::get('/laporan', function () {
            return redirect()->route('laporan.index');
        })->name('laporan');
        Route::get('/pengadaan', function () {
            return redirect()->route('laporan.index');
        })->name('pengadaan');
        Route::get('/rekapitulasi-anggaran', function () {
            return redirect()->route('laporan.index');
        })->name('rekapitulasi.anggaran');
        Route::get('/histori-persetujuan', function () {
            return redirect()->route('laporan.index');
        })->name('histori.persetujuan');
    });

});

require __DIR__ . '/auth.php';