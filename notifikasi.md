# Dokumentasi Sistem Notifikasi SI MALEO

Dokumen ini merangkum seluruh arsitektur, alur kerja, dan daftar pemicu (*triggers*) sistem notifikasi yang aktif pada aplikasi **SI MALEO**.

---

## 1. Ikhtisar Sistem (*Overview*)

Sistem notifikasi MALEO menerapkan **Kanal Ganda (*Dual Channel Notification*)**:
1. **In-App Notification (Lonceng Navbar)**: Notifikasi tersimpan di database dan langsung tampil secara *real-time* pada dropdown lonceng di antarmuka pengguna.
2. **Email Notification (SMTP)**: Setiap notifikasi yang masuk ke lonceng juga otomatis dikirimkan ke alamat email pengguna yang bersangkutan sebagai pemberitahuan resmi.

> **Prinsip Keamanan & Keandalan**:
> - Email berfungsi sebagai kanal pendamping (*complementary*).
> - Seluruh pengiriman email dibungkus dalam mekanisme *error handling* (`try-catch` & `report($e)`). Jika koneksi SMTP lambat atau gagal, transaksi database dan alur aplikasi utama **tetap berjalan lancar (tidak pernah menyebabkan error 500)**.
> - Alamat URL di email otomatis dikonversi menjadi URL absolut (`url($link)`) agar dapat langsung diakses dari inbox email penerima.

---

## 2. Arsitektur Komponen

### A. Database & Model
* **Tabel Database**: `notifikasi` (Migrasi: `database/migrations/2026_09_09_070005_create_notifikasis_table.php`)
* **Model Eloquent**: `App\Models\Notifikasi`
* **Struktur Kolom**:
  - `id`: Primary key (auto-increment)
  - `user_id`: Foreign key ke tabel `user` (penerima notifikasi)
  - `judul`: Judul singkat notifikasi
  - `pesan`: Uraian rincian notifikasi
  - `link`: Tautan relatif halaman terkait (misal `/peminjaman`, `/rka/histori`)
  - `dibaca`: Status boolean (`false` = belum dibaca, `true` = sudah dibaca)
  - `tipe`: Klasifikasi visual (`info`, `success`, `warning`, `danger`)
  - `timestamps`: `created_at` & `updated_at`

### B. Service Terpusat (`App\Services\NotifikasiService`)
Seluruh notifikasi di aplikasi dibuat melalui service terpusat ini untuk menjamin konsistensi antara data lonceng dan isi email:

1. **`NotifikasiService::kirim(...)`**
   - Mengirim notifikasi ke satu pengguna.
   - Parameter:
     - `User|int $user`: Instance model User atau ID penerima.
     - `string $judul`: Judul notifikasi.
     - `string $pesan`: Isi detail pesan.
     - `?string $link`: URL tujuan opsional.
     - `string $tipe`: Tipe badge lonceng (`info`/`success`/`warning`/`danger`).
     - `bool $kirimEmail = true`: Opsi pengiriman email (default aktif).
   - Menyimpan rekaman ke tabel `notifikasi` lalu memicu email jika user memiliki alamat email yang valid.

2. **`NotifikasiService::kirimMassal(...)`**
   - Mengirim notifikasi ke banyak pengguna sekaligus (misal ke semua Kaprog, semua Waka, atau tim Sarpras).
   - Menyimpan data lonceng secara *batch insert* untuk efisiensi kueri database.
   - Mengirim email dengan penanganan isolasi per-penerima (`try-catch` di dalam loop). Jika salah satu email penerima gagal, penerima lainnya tetap terkirim normal.
   - Melewati (*skip*) pengguna yang tidak memiliki alamat email.

### C. Mailable Notification (`App\Notifications\NotifikasiSistem`)
* Mengimplementasikan `ShouldQueue` dan menggunakan trait `Queueable`.
* Kanal pengiriman: `['mail']` (karena penyimpanan in-app sudah ditangani tabel `notifikasi`).
* **Format Email**:
  - **Subjek**: `{Judul Notifikasi} - SI MALEO`
  - **Sapaan**: `Halo, {Nama Pengguna}!`
  - **Badan Pesan**: Teks detail sesuai pesan di lonceng.
  - **Tombol Aksi**: Tombol *"Lihat Detail"* yang mengarah ke URL absolut halaman terkait.
  - **Penutup**: *"Salam hangat, Tim Pengelola SI MALEO SMK Negeri 1 Gorontalo"*.

### D. Antarmuka Dropdown Lonceng (Frontend & API)
* **Middleware Global**: `App\Http\Middleware\HandleInertiaRequests` membagikan data notifikasi pengguna secara otomatis ke setiap halaman:
  - `auth.notifications`: 10 notifikasi terbaru milik pengguna login.
  - `auth.unreadNotificationsCount`: Jumlah notifikasi yang belum dibaca (badge angka merah).
* **Komponen Navbar**: `resources/js/Components/Authenticated/Navbar.vue` menampilkan dropdown interaktif dengan format waktu relatif dan tombol tandai dibaca.
* **Controller**: `App\Http\Controllers\NotifikasiController`
  - `GET /notifikasi`: Mengambil daftar riwayat notifikasi.
  - `PATCH /notifikasi/{id}/read`: Menandai satu notifikasi telah dibaca.
  - `POST /notifikasi/read-all`: Menandai semua notifikasi pengguna telah dibaca.

---

## 3. Daftar Titik Pemicu Notifikasi (*Event Triggers*)

Berikut adalah seluruh peristiwa dalam sistem MALEO yang secara otomatis menghasilkan notifikasi lonceng dan email:

| Modul | Peristiwa Pemicu | Penerima Notifikasi | Controller / Lokasi |
| :--- | :--- | :--- | :--- |
| **RKA** | Waka membuka periode pengajuan RKA baru | Seluruh user dengan role `kaprog` & `koordinator_mapel` | `WakaRkaController::bukaPeriode()` |
| **RKA** | Kaprog/Koordinator Mapel mengirimkan usulan RKA | Seluruh user dengan role `waka` & `admin` | `RkaSubmissionController::submitRka()` |
| **RKA** | Waka menyelesaikan peninjauan usulan RKA (disetujui/revisi) | Pengguna pengaju usulan RKA bersangkutan | `WakaRkaController::simpanPeninjauan()` |
| **Laporan Kerusakan** | Admin/Petugas Sarpras menindaklanjuti laporan kerusakan | Pengguna pelapor kerusakan aset/ruangan | `LaporanKerusakanController::tindakLanjut()` |
| **Peminjaman Aset** | Guru / Pegawai mengajukan permohonan peminjaman aset | Seluruh petugas `sarpras` & `admin` | `PeminjamanController::store()` |
| **Peminjaman Aset** | Petugas Sarpras memvalidasi / menyetujui / menolak peminjaman | Pengguna peminjam aset | `PeminjamanController::validasi()` |
| **Pemeliharaan Aset** | Status pemeliharaan/perbaikan aset diperbarui / selesai | Penanggung jawab aset & staf sarpras | `PemeliharaanController::updateStatus()` |
| **Penghapusan Aset** | Staf mengajukan usulan penghapusan aset dari buku induk | User dengan role `waka` & `kepsek` | `PenghapusanAsetController::store()` |
| **Penghapusan Aset** | Usulan penghapusan aset disetujui / ditolak oleh pimpinan | Pengguna pemohon penghapusan aset | `PenghapusanAsetController::setujui()` & `tolak()` |
| **Mutasi Aset** | Aset dipindahkan antar ruangan / lokasi | Penanggung jawab ruangan asal & penanggung jawab ruangan tujuan | `MutasiAsetController::store()` |

---

## 4. Konfigurasi Lingkungan (*Environment*)

Konfigurasi pengiriman notifikasi email dikendalikan melalui berkas `.env`:

```env
# Mailer Transport
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=simasetmaleo@gmail.com
MAIL_PASSWORD=********
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=simaleosmkn1gorontalo@gmail.com
MAIL_FROM_NAME="SI MALEO"

# Queue Driver
QUEUE_CONNECTION=sync
```

> **Catatan Antrean (Queue)**:
> Saat ini `QUEUE_CONNECTION=sync` digunakan pada lingkungan pengembangan (email terkirim langsung saat aksi selesai). Class notifikasi telah siap (`ShouldQueue` & `Queueable`) apabila nantinya sistem dialihkan ke worker database (`QUEUE_CONNECTION=database`) tanpa perlu mengubah kode sumber.