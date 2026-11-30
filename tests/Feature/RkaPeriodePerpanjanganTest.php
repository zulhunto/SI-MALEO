<?php

namespace Tests\Feature;

use App\Models\Notifikasi;
use App\Models\ProgramKeahlian;
use App\Models\RkaItem;
use App\Models\RkaPeriode;
use App\Models\RkaProgram;
use App\Models\RkaSubmission;
use App\Models\TipeUser;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RkaPeriodePerpanjanganTest extends TestCase
{
    protected User $waka;
    protected User $kaprog;
    protected User $koordinatorMapel;
    protected User $guruPengusul;
    protected User $guruBiasa;
    protected ProgramKeahlian $programKeahlian;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepareRkaSchema();
        $this->seedUsers();
    }

    private function prepareRkaSchema(): void
    {
        Schema::dropIfExists('notifikasi');
        Schema::dropIfExists('rka_item');
        Schema::dropIfExists('rka_program');
        Schema::dropIfExists('rka_submission');
        Schema::dropIfExists('rka_periode');
        Schema::dropIfExists('user');
        Schema::dropIfExists('tipe_users');
        Schema::dropIfExists('program_keahlian');
        Schema::dropIfExists('pengaturan');

        Schema::create('pengaturan', function (Blueprint $table) {
            $table->id();
            $table->string('nama_sistem')->default('MALEO');
            $table->string('deskripsi')->nullable();
            $table->string('logo')->nullable();
            $table->string('logo_sidebar')->nullable();
            $table->timestamps();
        });

        Schema::create('program_keahlian', function (Blueprint $table) {
            $table->id();
            $table->string('kode_program_keahlian')->unique();
            $table->string('nama_program_keahlian');
            $table->string('kepala_program_keahlian')->nullable();
            $table->text('deskripsi')->nullable();
            $table->timestamps();
        });

        Schema::create('tipe_users', function (Blueprint $table) {
            $table->id();
            $table->string('role_utama');
            $table->string('nama_tipe');
            $table->text('deskripsi')->nullable();
            $table->json('permissions')->nullable();
            $table->timestamps();
        });

        Schema::create('user', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('username')->nullable()->unique();
            $table->string('email')->unique();
            $table->string('role')->nullable();
            $table->foreignId('tipe_user_id')->nullable()->constrained('tipe_users')->nullOnDelete();
            $table->foreignId('program_keahlian_id')->nullable()->constrained('program_keahlian')->nullOnDelete();
            $table->string('mapel')->nullable();
            $table->string('no_hp')->nullable();
            $table->string('foto')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('rka_periode', function (Blueprint $table) {
            $table->id();
            $table->integer('tahun_anggaran');
            $table->string('nama_periode');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('status')->default('buka');
            $table->text('keterangan')->nullable();
            $table->timestamp('finalisasi_operator_at')->nullable();
            $table->foreignId('finalisasi_operator_by')->nullable()->constrained('user')->nullOnDelete();
            $table->text('catatan_operator')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('user')->nullOnDelete();
            $table->timestamps();
        });

        $migration = require database_path('migrations/2026_11_30_200000_add_perpanjangan_fields_to_rka_periode_table.php');
        $migration->up();

        Schema::create('rka_submission', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->constrained('rka_periode')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('user')->cascadeOnDelete();
            $table->foreignId('program_keahlian_id')->nullable()->constrained('program_keahlian')->nullOnDelete();
            $table->string('nama_mapel')->nullable();
            $table->integer('tahun_anggaran');
            $table->string('status')->default('draft');
            $table->text('catatan_waka')->nullable();
            $table->timestamp('tanggal_pengajuan')->nullable();
            $table->timestamp('tanggal_selesai')->nullable();
            $table->timestamp('finalisasi_operator_at')->nullable();
            $table->foreignId('finalisasi_operator_by')->nullable()->constrained('user')->nullOnDelete();
            $table->text('catatan_operator')->nullable();
            $table->timestamps();
        });

        Schema::create('rka_program', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rka_submission_id')->constrained('rka_submission')->cascadeOnDelete();
            $table->string('nama_program');
            $table->string('kategori_program')->nullable();
            $table->string('kategori_lainnya')->nullable();
            $table->integer('urutan')->default(1);
            $table->json('estimasi_waktu')->nullable();
            $table->timestamps();
        });

        Schema::create('rka_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rka_program_id')->constrained('rka_program')->cascadeOnDelete();
            $table->text('kebutuhan');
            $table->text('spesifikasi')->nullable();
            $table->text('analisis_penggunaan')->nullable();
            $table->integer('volume');
            $table->string('satuan');
            $table->text('link_referensi')->nullable();
            $table->text('keterangan')->nullable();
            $table->string('keputusan')->nullable();
            $table->text('catatan_penolakan')->nullable();
            $table->text('catatan')->nullable();
            $table->string('status_tindak_lanjut')->nullable();
            $table->decimal('harga_satuan', 15, 2)->nullable();
            $table->decimal('total_harga', 15, 2)->nullable();
            $table->decimal('anggaran_barang_jasa', 15, 2)->default(0);
            $table->decimal('anggaran_modal', 15, 2)->default(0);
            $table->decimal('anggaran_jumlah', 15, 2)->default(0);
            $table->string('kode_rekening')->nullable();
            $table->string('kode_program')->nullable();
            $table->string('kode_prog')->nullable();
            $table->string('kode_sub_prog')->nullable();
            $table->string('kode_kegiatan')->nullable();
            $table->string('lokasi_kegiatan')->nullable();
            $table->timestamps();
        });

        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('user')->cascadeOnDelete();
            $table->string('judul');
            $table->text('pesan');
            $table->string('link')->nullable();
            $table->boolean('dibaca')->default(false);
            $table->string('tipe')->default('info');
            $table->timestamps();
        });
    }

    private function seedUsers(): void
    {
        $this->programKeahlian = ProgramKeahlian::create([
            'kode_program_keahlian'   => 'TKJ',
            'nama_program_keahlian'   => 'Teknik Komputer dan Jaringan',
            'kepala_program_keahlian' => 'Budi Santoso',
        ]);

        $tipePengusul = TipeUser::create([
            'role_utama'  => 'guru',
            'nama_tipe'   => 'Waka Kurikulum',
            'permissions' => ['rka_pengajuan'],
        ]);

        $this->waka = User::factory()->create([
            'name'  => 'Waka Sarpras',
            'email' => 'waka@test.local',
            'role'  => 'waka',
        ]);

        $this->kaprog = User::factory()->create([
            'name'                => 'Kaprog TKJ',
            'email'               => 'kaprog@test.local',
            'role'                => 'kaprog',
            'program_keahlian_id' => $this->programKeahlian->id,
        ]);

        $this->koordinatorMapel = User::factory()->create([
            'name'  => 'Koord Mapel Matematika',
            'email' => 'mapel@test.local',
            'role'  => 'koordinator_mapel',
            'mapel' => 'Matematika',
        ]);

        $this->guruPengusul = User::factory()->create([
            'name'         => 'Guru Pengusul RKA',
            'email'        => 'gurupengusul@test.local',
            'role'         => 'guru',
            'tipe_user_id' => $tipePengusul->id,
        ]);

        $this->guruBiasa = User::factory()->create([
            'name'  => 'Guru Biasa',
            'email' => 'gurubiasa@test.local',
            'role'  => 'guru',
        ]);
    }

    public function test_expired_open_period_automatically_closes_and_blocks_submission_access(): void
    {
        $periode = RkaPeriode::create([
            'tahun_anggaran'       => 2027,
            'nama_periode'         => 'Pengajuan RKA TA 2027',
            'tanggal_mulai'        => now()->subDays(10)->toDateString(),
            'tanggal_selesai'      => now()->subDays(2)->toDateString(),
            'tanggal_selesai_awal' => now()->subDays(2)->toDateString(),
            'status'               => 'buka',
            'created_by'           => $this->waka->id,
        ]);

        $submission = RkaSubmission::create([
            'periode_id'          => $periode->id,
            'user_id'             => $this->kaprog->id,
            'program_keahlian_id' => $this->programKeahlian->id,
            'tahun_anggaran'      => 2027,
            'status'              => 'draft',
        ]);

        $response = $this->actingAs($this->kaprog)->get('/rka/pengajuan');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Rka/Pengajuan')
            ->where('periodeAktif', null)
            ->where('periodeTerakhir.id', $periode->id)
            ->where('periodeTerakhir.status', 'tutup')
            ->where('periodeTerakhir.is_expired', true)
            ->where('periodeTerakhir.effective_status', 'waktu_berakhir')
        );

        $periode->refresh();
        $this->assertSame('tutup', $periode->status);
        $this->assertNotNull($periode->ditutup_otomatis_at);

        // Create program page redirects with descriptive error
        $this->actingAs($this->kaprog)
            ->get('/rka/program/create')
            ->assertRedirect(route('rka.pengajuan'))
            ->assertSessionHas('error');

        // Saving program & submitting RKA are forbidden
        $this->actingAs($this->kaprog)
            ->post('/rka/program', [
                'submission_id'    => $submission->id,
                'nama_program'     => 'Program Baru',
                'kategori_program' => 'peralatan_bahan_praktik',
                'items'            => [
                    ['kebutuhan' => 'Router', 'volume' => 2, 'satuan' => 'Unit'],
                ],
            ])
            ->assertStatus(403);

        $this->actingAs($this->kaprog)
            ->post("/rka/submit/{$submission->id}")
            ->assertStatus(403);
    }

    public function test_waka_cannot_reopen_expired_period_without_extending_date(): void
    {
        $periode = RkaPeriode::create([
            'tahun_anggaran'  => 2027,
            'nama_periode'    => 'Pengajuan RKA TA 2027',
            'tanggal_mulai'   => now()->subDays(10)->toDateString(),
            'tanggal_selesai' => now()->subDay()->toDateString(),
            'status'          => 'tutup',
            'created_by'      => $this->waka->id,
        ]);

        $response = $this->actingAs($this->waka)
            ->from('/waka/rka')
            ->patch("/waka/rka/periode/{$periode->id}/toggle", []);

        $response->assertRedirect('/waka/rka');
        $response->assertSessionHasErrors('tanggal_selesai');
        $this->assertSame('tutup', $periode->fresh()->status);
    }

    public function test_waka_can_reopen_expired_period_with_new_end_date_via_toggle(): void
    {
        $oldEnd = now()->subDays(2)->toDateString();
        $newEnd = now()->addDays(5)->toDateString();

        $periode = RkaPeriode::create([
            'tahun_anggaran'      => 2027,
            'nama_periode'        => 'Pengajuan RKA TA 2027',
            'tanggal_mulai'       => now()->subDays(10)->toDateString(),
            'tanggal_selesai'     => $oldEnd,
            'status'              => 'tutup',
            'ditutup_otomatis_at' => now()->subDay(),
            'created_by'          => $this->waka->id,
        ]);

        $response = $this->actingAs($this->waka)
            ->from('/waka/rka')
            ->patch("/waka/rka/periode/{$periode->id}/toggle", [
                'tanggal_selesai'     => $newEnd,
                'alasan_perpanjangan' => 'Banyak jurusan masih melengkapi RAB.',
            ]);

        $response->assertRedirect('/waka/rka');
        $response->assertSessionHas('success');

        $periode->refresh();
        $this->assertSame('buka', $periode->status);
        $this->assertNull($periode->ditutup_otomatis_at);
        $this->assertSame($oldEnd, $periode->tanggal_selesai_awal->toDateString());
        $this->assertSame($newEnd, $periode->tanggal_selesai->toDateString());
        $this->assertSame(1, $periode->jumlah_perpanjangan);
        $this->assertSame('Banyak jurusan masih melengkapi RAB.', $periode->alasan_perpanjangan);
        $this->assertCount(1, $periode->riwayat_perpanjangan);
        $this->assertTrue($periode->isAktif());

        // Notifikasi terkirim ke kaprog, koordinator_mapel, dan guru dengan izin rka_pengajuan (bukan guru biasa)
        $this->assertTrue(Notifikasi::where('user_id', $this->kaprog->id)->exists());
        $this->assertTrue(Notifikasi::where('user_id', $this->koordinatorMapel->id)->exists());
        $this->assertTrue(Notifikasi::where('user_id', $this->guruPengusul->id)->exists());
        $this->assertFalse(Notifikasi::where('user_id', $this->guruBiasa->id)->exists());
    }

    public function test_waka_can_reopen_non_expired_closed_period_with_optional_extension_via_toggle(): void
    {
        $oldEnd = now()->addDays(2)->toDateString();
        $newEnd = now()->addDays(9)->toDateString();

        $periode = RkaPeriode::create([
            'tahun_anggaran'       => 2027,
            'nama_periode'         => 'Pengajuan RKA TA 2027',
            'tanggal_mulai'        => now()->subDays(5)->toDateString(),
            'tanggal_selesai'      => $oldEnd,
            'tanggal_selesai_awal' => $oldEnd,
            'status'               => 'tutup',
            'created_by'           => $this->waka->id,
        ]);

        $this->actingAs($this->waka)
            ->from('/waka/rka')
            ->patch("/waka/rka/periode/{$periode->id}/toggle", [
                'tanggal_selesai'     => $newEnd,
                'alasan_perpanjangan' => 'Sekaligus diperpanjang saat dibuka',
            ])
            ->assertRedirect('/waka/rka')
            ->assertSessionHas('success');

        $periode->refresh();
        $this->assertSame('buka', $periode->status);
        $this->assertSame($newEnd, $periode->tanggal_selesai->toDateString());
        $this->assertSame(1, $periode->jumlah_perpanjangan);
        $this->assertTrue(Notifikasi::where('user_id', $this->kaprog->id)->exists());
        $this->assertTrue(Notifikasi::where('user_id', $this->koordinatorMapel->id)->exists());
    }

    public function test_waka_can_extend_active_and_expired_periods_with_history_and_options(): void
    {
        $initialEnd = now()->addDays(3)->toDateString();
        $firstExtend = now()->addDays(10)->toDateString();

        $periode = RkaPeriode::create([
            'tahun_anggaran'       => 2027,
            'nama_periode'         => 'Pengajuan RKA TA 2027',
            'tanggal_mulai'        => now()->subDays(5)->toDateString(),
            'tanggal_selesai'      => $initialEnd,
            'tanggal_selesai_awal' => $initialEnd,
            'status'               => 'buka',
            'created_by'           => $this->waka->id,
        ]);

        // 1. Extend while still active
        $this->actingAs($this->waka)
            ->from('/waka/rka')
            ->patch("/waka/rka/periode/{$periode->id}/extend", [
                'tanggal_selesai'     => $firstExtend,
                'alasan_perpanjangan' => 'Perpanjangan tahap 1',
                'kirim_notifikasi'    => true,
            ])
            ->assertRedirect('/waka/rka')
            ->assertSessionHas('success');

        $periode->refresh();
        $this->assertSame('buka', $periode->status);
        $this->assertSame($initialEnd, $periode->tanggal_selesai_awal->toDateString());
        $this->assertSame($firstExtend, $periode->tanggal_selesai->toDateString());
        $this->assertSame(1, $periode->jumlah_perpanjangan);

        // 2. Simulate expiration in DB and verify /waka/rka syncs it to tutup
        $expiredEnd = now()->subDay()->toDateString();
        $periode->update(['tanggal_selesai' => $expiredEnd, 'status' => 'buka']);

        $this->actingAs($this->waka)
            ->get('/waka/rka')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Waka/Rka/Index')
                ->where('periodes.0.status', 'tutup')
                ->where('periodes.0.effective_status', 'waktu_berakhir')
            );

        // 3. Extend again while keeping buka_kembali = false
        $secondExtend = now()->addDays(4)->toDateString();
        Notifikasi::query()->delete();

        $this->actingAs($this->waka)
            ->from('/waka/rka')
            ->patch("/waka/rka/periode/{$periode->id}/extend", [
                'tanggal_selesai'     => $secondExtend,
                'alasan_perpanjangan' => 'Perpanjangan sementara masih tutup',
                'buka_kembali'        => false,
                'kirim_notifikasi'    => true,
            ])
            ->assertRedirect('/waka/rka');

        $periode->refresh();
        $this->assertSame('tutup', $periode->status);
        $this->assertSame(2, $periode->jumlah_perpanjangan);
        $this->assertCount(2, $periode->riwayat_perpanjangan);
        $this->assertSame(0, Notifikasi::count());

        // 4. Extend again with buka_kembali = true
        $thirdExtend = now()->addDays(12)->toDateString();
        $this->actingAs($this->waka)
            ->from('/waka/rka')
            ->patch("/waka/rka/periode/{$periode->id}/extend", [
                'tanggal_selesai'     => $thirdExtend,
                'alasan_perpanjangan' => 'Dibuka kembali',
                'buka_kembali'        => true,
                'kirim_notifikasi'    => true,
            ])
            ->assertRedirect('/waka/rka');

        $periode->refresh();
        $this->assertSame('buka', $periode->status);
        $this->assertSame(3, $periode->jumlah_perpanjangan);
        $this->assertTrue($periode->isAktif());
        $this->assertGreaterThan(0, Notifikasi::count());
    }

    public function test_kaprog_can_resume_existing_draft_and_submit_rka_after_period_extension(): void
    {
        $periode = RkaPeriode::create([
            'tahun_anggaran'       => 2027,
            'nama_periode'         => 'Pengajuan RKA TA 2027',
            'tanggal_mulai'        => now()->subDays(7)->toDateString(),
            'tanggal_selesai'      => now()->addDays(2)->toDateString(),
            'tanggal_selesai_awal' => now()->addDays(2)->toDateString(),
            'status'               => 'buka',
            'created_by'           => $this->waka->id,
        ]);

        // Kaprog creates draft & adds 1 program
        $this->actingAs($this->kaprog)->get('/rka/pengajuan')->assertStatus(200);
        $submission = RkaSubmission::where('user_id', $this->kaprog->id)
            ->where('periode_id', $periode->id)
            ->firstOrFail();

        $this->actingAs($this->kaprog)
            ->post('/rka/program', [
                'submission_id'    => $submission->id,
                'nama_program'     => 'Pengadaan Praktik TKJ',
                'kategori_program' => 'peralatan_bahan_praktik',
                'items'            => [
                    ['kebutuhan' => 'Switch Manageable', 'volume' => 3, 'satuan' => 'Unit'],
                ],
            ])
            ->assertRedirect(route('rka.pengajuan'));

        $program = RkaProgram::where('rka_submission_id', $submission->id)->firstOrFail();

        // Simulate deadline passing
        $periode->update(['tanggal_selesai' => now()->subDay()->toDateString()]);

        // Kaprog is blocked from edit & submit
        $this->actingAs($this->kaprog)
            ->get("/rka/program/{$program->id}/edit")
            ->assertRedirect(route('rka.pengajuan'))
            ->assertSessionHas('error');

        $this->actingAs($this->kaprog)
            ->post("/rka/submit/{$submission->id}")
            ->assertStatus(403);

        // Waka extends period to today + 7 days
        $this->actingAs($this->waka)
            ->patch("/waka/rka/periode/{$periode->id}/extend", [
                'tanggal_selesai'     => now()->addDays(7)->toDateString(),
                'alasan_perpanjangan' => 'Tambahan waktu finalisasi TKJ',
                'buka_kembali'        => true,
            ])
            ->assertRedirect();

        // Kaprog can view /rka/pengajuan with extension details, edit program, and submit RKA
        $expectedEnd = now()->addDays(7)->toDateString();
        $this->actingAs($this->kaprog)
            ->get('/rka/pengajuan')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Rka/Pengajuan')
                ->where('periodeAktif.id', $periode->id)
                ->where('periodeAktif.tanggal_selesai', $expectedEnd)
                ->where('periodeAktif.jumlah_perpanjangan', 1)
                ->where('submission.id', $submission->id)
            );

        $this->actingAs($this->kaprog)
            ->get("/rka/program/{$program->id}/edit")
            ->assertStatus(200);

        $this->actingAs($this->kaprog)
            ->from('/rka/pengajuan')
            ->post("/rka/submit/{$submission->id}")
            ->assertRedirect('/rka/pengajuan')
            ->assertSessionHas('success');

        $this->assertSame('diajukan', $submission->fresh()->status);
    }

    public function test_validation_and_authorization_guards_for_extend_periode(): void
    {
        $currentEnd = now()->addDays(5)->toDateString();

        $periode = RkaPeriode::create([
            'tahun_anggaran'  => 2027,
            'nama_periode'    => 'Pengajuan RKA TA 2027',
            'tanggal_mulai'   => now()->subDays(2)->toDateString(),
            'tanggal_selesai' => $currentEnd,
            'status'          => 'buka',
            'created_by'      => $this->waka->id,
        ]);

        // Kaprog forbidden from extending / managing periods
        $this->actingAs($this->kaprog)
            ->patch("/waka/rka/periode/{$periode->id}/extend", [
                'tanggal_selesai' => now()->addDays(10)->toDateString(),
            ])
            ->assertStatus(403);

        // Extending to same or earlier date fails validation
        $this->actingAs($this->waka)
            ->from('/waka/rka')
            ->patch("/waka/rka/periode/{$periode->id}/extend", [
                'tanggal_selesai' => $currentEnd,
            ])
            ->assertRedirect('/waka/rka')
            ->assertSessionHasErrors('tanggal_selesai');

        // Finished (archived) period cannot be extended
        $periode->update(['status' => 'selesai']);
        $this->actingAs($this->waka)
            ->from('/waka/rka')
            ->patch("/waka/rka/periode/{$periode->id}/extend", [
                'tanggal_selesai' => now()->addDays(10)->toDateString(),
            ])
            ->assertRedirect('/waka/rka')
            ->assertSessionHas('error');
    }
}
