# PRD Sistem Informasi MALEO

## 1. Informasi Dokumen

| | |
|---|---|
| Nama Sistem | MALEO |
| Kepanjangan | Monitoring Aset, Layanan, dan Evaluasi Operasional |
| Nama Lengkap Sistem | Sistem Informasi Manajemen Inventaris dan Aset Berbasis Web pada Bagian Sarana dan Prasarana SMK Negeri 1 Gorontalo |
| Lingkup Studi | Magang |
| Versi Dokumen | 1.3 |

---

## 2. Latar Belakang

Pengelolaan sarana dan prasarana di SMK Negeri 1 Gorontalo saat ini diasumsikan masih dilakukan secara manual atau semi-manual, sehingga rawan terjadi ketidaksesuaian data aset (lokasi, kondisi, status pinjam), proses peminjaman yang lambat, serta sulitnya pelacakan riwayat mutasi dan pemeliharaan aset. MALEO dirancang untuk mendigitalisasi seluruh proses tersebut agar data lebih akurat, proses lebih cepat, dan pertanggungjawaban aset lebih mudah diaudit.

## 3. Tujuan

1. Menyediakan sistem pencatatan inventaris aset yang terpusat dan akurat, mencakup aset modal maupun barang habis pakai.
2. Mempermudah proses peminjaman dan pengembalian sarana/prasarana melalui alur digital, baik melalui scan QR Code maupun input manual.
3. Mendukung tertib administrasi aset sesuai siklus hidup aset (pengadaan → penggunaan → pemeliharaan → mutasi → penghapusan).
4. Menyediakan laporan dan dokumen administratif (KIB, KIR, rekapitulasi) secara otomatis.
5. Memberikan visibilitas kondisi dan status aset kepada pengambil kebijakan (Waka Sarpras) melalui fungsi monitoring dan evaluasi operasional.
6. Meningkatkan responsivitas pengelolaan aset melalui notifikasi otomatis (sistem dan email) pada setiap proses penting.

## 4. Ruang Lingkup

**Termasuk dalam ruang lingkup:**
- Manajemen inventaris aset (dengan QR Code), terklasifikasi menjadi Aset Modal dan Barang Habis Pakai, serta dapat difilter berdasarkan tahun
- Manajemen ruangan
- Manajemen peminjaman & pengembalian sarana-prasarana (layanan), dengan dua metode input: scan QR Code dan input manual
- Manajemen pengadaan, pemeliharaan, mutasi, dan penghapusan aset
- Pelaporan aset rusak dengan lampiran foto bukti kerusakan
- Manajemen pengguna & hak akses
- Laporan, cetak dokumen (PDF via DomPDF), dan dashboard monitoring & evaluasi
- Import dan export data (Excel) pada fitur-fitur yang relevan
- Notifikasi sistem dan email

**Di luar ruang lingkup (asumsi):**
- Modul keuangan/akuntansi aset (penyusutan nilai aset secara akuntansi)
- Integrasi dengan sistem SIMAK-BMN/BMD milik pemerintah
- Manajemen inventaris di luar lingkungan sekolah (mis. aset milik yayasan/komite terpisah)

## 5. Definisi Istilah

| Istilah | Keterangan |
|---|---|
| Aset/Barang | Barang inventaris milik sekolah yang dikelola sistem |
| Aset Modal | Aset tetap bernilai tinggi dengan masa pakai lebih dari 1 tahun (mis. komputer, mesin, kendaraan) |
| Barang Habis Pakai | Barang yang habis atau berkurang jumlahnya dalam waktu relatif singkat (mis. ATK, bahan praktik) |
| Mutasi | Perpindahan lokasi/penanggung jawab aset secara permanen |
| KIB | Kartu Inventaris Barang |
| KIR | Kartu Inventaris Ruangan |
| Waka Sarpras | Wakil Kepala Sekolah Bidang Sarana dan Prasarana |
| Kajur/PJ Lab | Kepala Jurusan / Penanggung Jawab Laboratorium |
| Monitoring | Fungsi pemantauan kondisi dan status aset/ruangan secara real-time |
| Layanan | Fungsi peminjaman dan pengembalian sarana-prasarana |
| Evaluasi Operasional | Fungsi pelaporan dan rekapitulasi untuk pengambilan keputusan Waka Sarpras |
| DomPDF | Library Laravel untuk merender dokumen HTML/Blade menjadi file PDF |
| Data Table | Komponen antarmuka untuk menampilkan data tabular dengan fitur cari, filter, urut, dan pagination |

## 6. Pengguna Sistem & Hak Akses

| Role | Ringkasan Fitur Utama |
|---|---|
| Admin | Kelola user, hak akses, data master, konfigurasi sistem, log aktivitas; kelola inventaris aset (modal & habis pakai) termasuk generate ID dan QR Code; kelola ruangan; validasi peminjaman/pengembalian (scan QR atau manual); input pengadaan, pemeliharaan, mutasi; ajukan penghapusan; tindak lanjuti laporan kerusakan; import data (pengguna, aset) via Excel; ekspor data via Excel; cetak dokumen (KIB, KIR, rekapitulasi, berita acara) dalam format PDF |
| Wakil Kepsek Sarpras (Waka) | Dashboard/monitoring, kelola/mendata seluruh aset, lihat informasi peminjaman, approve peminjaman aset, approval pengadaan & penghapusan aset, menerima informasi pelaporan aset rusak, laporan data aset, data peminjaman, laporan data barang rusak; ekspor laporan peminjaman dan laporan kerusakan ke Excel |
| Kepala Jurusan/PJ Lab | Lapor aset rusak (manual atau scan QR, wajib lampirkan foto bukti kerusakan) khusus jurusan/lab-nya, ajukan peminjaman (scan QR atau manual), lihat inventaris jurusan (scoped) |
| Guru | Ajukan peminjaman barang & ruangan (scan QR atau manual) |
| Umum | Ajukan peminjaman ruangan saja (scan QR atau manual) |

> **Catatan:** Role *Admin* dan *Admin Sarpras* pada versi sebelumnya digabung menjadi satu role, yaitu **Admin**, yang menangani seluruh operasional harian pengelolaan aset dan layanan. Validasi utama peminjaman dilakukan oleh Admin, sementara Waka Sarpras memiliki akses tambahan untuk melakukan approve terhadap pengajuan peminjaman aset sebagai bagian dari fungsi monitoring dan evaluasi.

## 7. Kebutuhan Fungsional (Functional Requirements)

### 7.1 Manajemen Pengguna & Hak Akses
| ID | Kebutuhan |
|---|---|
| FR-01 | Admin dapat menambah, mengubah, dan menonaktifkan akun pengguna |
| FR-02 | Admin dapat menetapkan role pengguna |
| FR-03 | Sistem membatasi akses fitur berdasarkan role (RBAC) |
| FR-53 | Admin dapat mengimpor data pengguna secara massal melalui file Excel dengan template yang disediakan sistem |

### 7.2 Manajemen Data Master
| ID | Kebutuhan |
|---|---|
| FR-04 | Admin mengelola data master kategori aset (Aset Modal/Barang Habis Pakai), jenis ruangan, dan satuan barang |

### 7.3 Manajemen Inventaris Aset
| ID | Kebutuhan |
|---|---|
| FR-05 | Admin dapat menambah, mengubah, menghapus data aset yang diklasifikasikan menjadi dua kategori: **Aset Modal** dan **Barang Habis Pakai** |
| FR-06 | Setiap data aset ditandai dengan atribut: Penanggung Jawab (per jurusan), Lokasi, Kondisi barang, dan Jumlah barang |
| FR-07 | Data aset dapat difilter berdasarkan tahun perolehan/tahun pengelolaan |
| FR-08 | Proses pembuatan aset baru diawali dengan input nama aset, kemudian sistem otomatis membuatkan ID aset unik |
| FR-09 | Sistem otomatis men-generate QR Code berdasarkan ID aset; setiap jenis aset memiliki ID dan kode QR yang berbeda |
| FR-10 | Admin dapat mencetak label QR Code aset |
| FR-11 | Input maupun pembaruan data aset dapat dilakukan melalui scan QR Code (memuat data secara otomatis), selain input manual melalui form |
| FR-12 | Sistem menyimpan riwayat perubahan kondisi aset (baik/rusak ringan/rusak berat) |
| FR-54 | Admin dapat mengimpor data aset secara massal melalui file Excel; sistem memvalidasi format dan menampilkan baris yang gagal diimpor beserta alasannya |
| FR-55 | Admin dapat mengekspor data aset (terfilter berdasarkan kategori/tahun) ke file Excel |
| FR-56 | Daftar aset ditampilkan dalam bentuk data table dengan fitur pencarian, filter kolom (kategori, kondisi, jurusan, tahun), pengurutan, dan pagination |

### 7.4 Manajemen Ruangan
| ID | Kebutuhan |
|---|---|
| FR-13 | Admin dapat menambah, mengubah, menghapus data ruangan (nama, jenis, kapasitas, lokasi, status ketersediaan) |
| FR-14 | Sistem menampilkan daftar aset yang berada di masing-masing ruangan |

### 7.5 Manajemen Peminjaman & Pengembalian (Layanan)
| ID | Kebutuhan |
|---|---|
| FR-15 | Guru dapat mengajukan peminjaman barang dan/atau ruangan |
| FR-16 | Umum hanya dapat mengajukan peminjaman ruangan |
| FR-17 | Kajur/PJ Lab dapat mengajukan peminjaman barang dan ruangan |
| FR-18 | Pengajuan peminjaman dapat dilakukan melalui dua metode: **scan QR Code** aset/ruangan atau **input manual** melalui pencarian data pada sistem |
| FR-19 | Admin memvalidasi (approve/reject) pengajuan peminjaman |
| FR-20 | Sistem mencatat status peminjaman (menunggu, disetujui, ditolak, dipinjam, dikembalikan) |
| FR-21 | Proses pengembalian dapat dilakukan melalui **scan QR Code** aset atau **pencarian data transaksi secara manual** pada sistem |
| FR-22 | Sistem otomatis mencocokkan hasil scan/input manual dengan transaksi peminjaman aktif dan mengubah status menjadi "dikembalikan" |
| FR-23 | Sistem mencatat kondisi aset pada saat dikembalikan |
| FR-24 | Pengaju dapat melihat status dan riwayat peminjaman miliknya |
| FR-57 | Admin/Waka Sarpras dapat mengekspor data peminjaman ke file Excel, dapat difilter berdasarkan rentang tanggal dan status |
| FR-58 | Daftar peminjaman ditampilkan dalam bentuk data table dengan filter status (menunggu, disetujui, ditolak, dipinjam, dikembalikan) dan pencarian berdasarkan nama pengaju/aset |

### 7.6 Manajemen Pengadaan Aset
| ID | Kebutuhan |
|---|---|
| FR-25 | Admin dapat menginput data pengadaan aset baru (sumber dana, tanggal, jumlah) |
| FR-26 | Waka Sarpras menyetujui/menolak pengajuan pengadaan aset |
| FR-27 | Aset yang disetujui otomatis masuk ke data inventaris lengkap dengan ID dan QR Code baru |

### 7.7 Manajemen Pemeliharaan Aset
| ID | Kebutuhan |
|---|---|
| FR-28 | Admin dapat mencatat jadwal pemeliharaan/perbaikan aset |
| FR-29 | Admin dapat mencatat riwayat pemeliharaan aset (tanggal, biaya, hasil) |

### 7.8 Manajemen Mutasi Aset
| ID | Kebutuhan |
|---|---|
| FR-30 | Admin dapat mencatat perpindahan aset antar ruangan/jurusan |
| FR-31 | Sistem mencatat riwayat mutasi aset (lokasi asal, lokasi tujuan, tanggal, alasan) |

### 7.9 Manajemen Penghapusan Aset
| ID | Kebutuhan |
|---|---|
| FR-32 | Admin dapat mengajukan penghapusan aset (rusak total, hilang, usang) |
| FR-33 | Waka Sarpras menyetujui/menolak pengajuan penghapusan aset |
| FR-34 | Aset yang dihapus tidak lagi tampil di inventaris aktif namun tetap tersimpan sebagai arsip |

### 7.10 Pelaporan Aset Rusak
| ID | Kebutuhan |
|---|---|
| FR-35 | Kajur/PJ Lab dapat melaporkan aset rusak di jurusan/lab tanggung jawabnya melalui metode **input manual** atau **scan QR Code** aset |
| FR-36 | Pelaporan aset rusak wajib melampirkan foto bukti kerusakan, baik pada metode manual maupun scan QR |
| FR-37 | Foto bukti kerusakan dapat diunggah lebih dari 1 (satu) foto per laporan, dengan ukuran maksimal **1 MB per foto** |
| FR-38 | Laporan kerusakan diteruskan ke Admin dan Waka Sarpras untuk ditindaklanjuti |
| FR-39 | Admin/Waka Sarpras menandai jenis/kategori kerusakan serta status tindak lanjut (**diperbaiki** atau **diganti**) pada setiap laporan barang rusak |
| FR-59 | Admin/Waka Sarpras dapat mengekspor data laporan kerusakan ke file Excel |
| FR-60 | Daftar laporan kerusakan ditampilkan dalam bentuk data table dengan filter status tindak lanjut (diperbaiki/diganti) dan jurusan/lab pelapor |

### 7.11 Laporan & Cetak Dokumen
| ID | Kebutuhan |
|---|---|
| FR-40 | Sistem dapat mencetak Kartu Inventaris Barang (KIB) |
| FR-41 | Sistem dapat mencetak Kartu Inventaris Ruangan (KIR) |
| FR-42 | Sistem dapat mencetak laporan rekapitulasi kondisi aset, dapat difilter berdasarkan tahun dan kategori aset |
| FR-43 | Sistem dapat mencetak berita acara peminjaman/pengembalian |
| FR-61 | Seluruh dokumen cetak (KIB, KIR, laporan rekapitulasi, berita acara peminjaman/pengembalian) digenerate dalam format PDF menggunakan library **DomPDF** |
| FR-62 | Sistem dapat mengekspor laporan rekapitulasi kondisi aset ke file Excel, selain format PDF |

### 7.12 Dashboard, Monitoring & Evaluasi Operasional
| ID | Kebutuhan |
|---|---|
| FR-44 | Sistem menampilkan ringkasan jumlah aset per kondisi, kategori (modal/habis pakai), dan tahun |
| FR-45 | Sistem menampilkan status ketersediaan ruangan |
| FR-46 | Sistem menampilkan statistik/tren peminjaman untuk keperluan evaluasi operasional |
| FR-47 | Waka Sarpras dapat mengakses laporan data aset, data peminjaman, dan laporan data barang rusak |
| FR-48 | Waka Sarpras dapat melakukan approve terhadap pengajuan peminjaman aset |

### 7.13 Notifikasi
| ID | Kebutuhan |
|---|---|
| FR-49 | Sistem mengirim notifikasi (in-app dan email) kepada Admin dan Waka Sarpras untuk setiap proses: penambahan data aset, pengajuan peminjaman, pengembalian, dan pelaporan aset rusak |
| FR-50 | Sistem mengirim notifikasi pengingat jatuh tempo pengembalian barang |
| FR-51 | Sistem mengirim notifikasi status pengajuan (disetujui/ditolak) kepada pengaju |

### 7.14 Log Aktivitas
| ID | Kebutuhan |
|---|---|
| FR-52 | Sistem mencatat log aktivitas pengguna (siapa mengubah data apa dan kapan) |

## 8. Kebutuhan Non-Fungsional

| Kategori | Kebutuhan |
|---|---|
| Usability | Antarmuka sederhana dan mudah digunakan oleh guru/staf non-teknis |
| Security | Autentikasi login, kontrol akses berbasis role (RBAC), password terenkripsi |
| Performance | Proses scan QR dan pencocokan transaksi maksimal 2 detik |
| Reliability | Backup data dilakukan secara berkala |
| Compatibility | Dapat diakses melalui browser desktop maupun mobile (responsive), termasuk untuk keperluan scan QR via kamera perangkat |
| Maintainability | Struktur kode mengikuti pola arsitektur yang terstandarisasi (mis. MVC) |
| Storage | Ukuran file foto bukti kerusakan dibatasi maksimal 1 MB per foto |
| Integration | Sistem terintegrasi dengan layanan email (SMTP) untuk pengiriman notifikasi kepada Admin dan Waka Sarpras |
| Technology Stack | Frontend dibangun dengan **Vue 3** (Composition API) terintegrasi Laravel melalui Inertia.js |
| Document Generation | Pembuatan dokumen cetak (PDF) menggunakan library **DomPDF** (barryvdh/laravel-dompdf) |
| Data Exchange | Import/export data menggunakan library **Laravel Excel** (maatwebsite/excel), mendukung format .xlsx |
| Data Presentation | Seluruh halaman listing data menggunakan komponen data table reusable dengan server-side pagination untuk performa pada data besar |

## 9. Alur Proses Utama

**Alur Pembuatan Aset Baru & QR Code:**
Admin input nama aset → sistem otomatis membuat ID aset unik → sistem otomatis men-generate kode QR berdasarkan ID aset → Admin melengkapi data aset (kategori aset modal/habis pakai, penanggung jawab jurusan, lokasi, kondisi, jumlah, tahun) → notifikasi terkirim ke Admin dan Waka Sarpras (sistem & email).

**Alur Peminjaman & Pengembalian (Layanan):**
Pengaju login → mengajukan peminjaman melalui scan QR Code atau input manual → Admin memvalidasi (approve/reject) → notifikasi terkirim ke pengaju, Admin, dan Waka Sarpras → jika disetujui, barang/ruangan berstatus "dipinjam" → saat pengembalian, Admin memproses melalui scan QR Code aset atau pencarian data transaksi secara manual → sistem mencocokkan dengan transaksi aktif → status otomatis berubah "dikembalikan" → kondisi aset dicatat → notifikasi terkirim ke Admin dan Waka Sarpras.

**Alur Pengadaan Aset:**
Admin input data pengadaan → Waka Sarpras approve/reject → jika disetujui, aset otomatis masuk data inventaris dengan ID dan QR Code baru.

**Alur Penghapusan Aset:**
Admin mengajukan penghapusan → Waka Sarpras approve/reject → jika disetujui, aset diarsipkan (tidak tampil di inventaris aktif).

**Alur Pelaporan Kerusakan:**
Kajur/PJ Lab memilih metode pelaporan (input manual atau scan QR Code aset) → melampirkan foto bukti kerusakan (1 atau lebih, maksimal 1 MB per foto) → submit laporan → notifikasi terkirim ke Admin dan Waka Sarpras (sistem & email) → Admin/Waka Sarpras menandai jenis kerusakan dan status (diperbaiki/diganti) → jika diperbaiki, dijadwalkan pemeliharaan; jika diganti, dapat berlanjut ke proses penghapusan dan pengadaan.

**Alur Import Data (Aset/Pengguna) via Excel:**
Admin mengunduh template Excel dari sistem → mengisi data sesuai format template → mengunggah file → sistem memvalidasi setiap baris → baris valid tersimpan ke database, baris gagal ditampilkan beserta pesan error tanpa membatalkan baris yang valid → Admin dapat memperbaiki dan mengunggah ulang baris yang gagal.

**Alur Export Data & Cetak Dokumen:**
Pengguna (Admin/Waka Sarpras) menentukan filter pada data table (kategori/tahun/status/rentang tanggal) → memilih ekspor Excel atau cetak PDF → sistem menghasilkan file sesuai data terfilter → file diunduh oleh pengguna.

## 10. Entitas Data Utama

`User`, `Role`, `Aset/Barang` (atribut: kategori Aset Modal/Barang Habis Pakai, ID Aset, QR Code, Penanggung Jawab, Lokasi, Kondisi, Jumlah, Tahun), `Kategori Aset`, `Ruangan`, `Peminjaman`, `Detail Peminjaman`, `Pengadaan`, `Pemeliharaan`, `Mutasi`, `Penghapusan`, `Laporan Kerusakan`, `Foto Bukti Kerusakan`, `Notifikasi`, `Log Aktivitas`

## 11. Asumsi dan Batasan

- Sistem digunakan secara internal di lingkungan SMK Negeri 1 Gorontalo, dengan akses melalui jaringan internet/intranet sekolah.
- Label QR Code dicetak dan ditempel secara fisik pada aset oleh Admin.
- Sistem bersifat administratif, tidak mencakup perhitungan akuntansi/penyusutan nilai aset.
- Role Admin dan Admin Sarpras digabung menjadi satu role (Admin) yang menangani seluruh operasional harian pengelolaan aset dan layanan.
- Notifikasi email memerlukan konfigurasi layanan SMTP/pihak ketiga (mis. SMTP sekolah atau layanan email transaksional).
- Metode pengembangan sistem (Waterfall/Agile) mengikuti ketentuan yang ditetapkan di Bab 3 metode penelitian — belum ditentukan dalam dokumen ini.
- Format template Excel untuk import data ditentukan dan disediakan oleh sistem; pengguna wajib mengikuti template tersebut agar data valid.
- Tampilan dan interaksi frontend dibangun sepenuhnya menggunakan Vue 3, tanpa framework frontend lain yang bercampur di modul yang sama.

## 12. Kriteria Keberhasilan

- Setiap role dapat menjalankan seluruh fungsi utamanya sesuai hak akses yang ditetapkan.
- Data aset dapat diklasifikasikan dan difilter secara akurat berdasarkan kategori (aset modal/barang habis pakai) dan tahun.
- Proses validasi peminjaman dan pengembalian aset via scan QR maupun input manual terbukti lebih cepat dan akurat dibanding pencatatan manual sepenuhnya.
- Setiap proses penting (penambahan aset, peminjaman, pengembalian, pelaporan kerusakan) menghasilkan notifikasi yang diterima Admin dan Waka Sarpras secara real-time, baik di sistem maupun email.
- Data lokasi dan kondisi aset di sistem selalu konsisten dengan kondisi fisik di lapangan.
- Dokumen administratif (KIB, KIR, rekapitulasi) dapat dihasilkan sistem sesuai kebutuhan audit/pelaporan sekolah dalam format PDF yang rapi dan konsisten.
- Fungsi monitoring dan evaluasi operasional memberikan gambaran yang jelas kepada Waka Sarpras untuk pengambilan keputusan.
- Proses import dan export data (Excel) berjalan akurat tanpa kehilangan/kerusakan data pada volume data yang wajar.
- Seluruh halaman listing data (data table) responsif dan tetap performan meski jumlah data bertambah besar.

## 13. Spesifikasi Data Table

Fitur yang menampilkan daftar data (aset, ruangan, peminjaman, pengadaan, pemeliharaan, mutasi, penghapusan, laporan kerusakan, log aktivitas) menggunakan komponen data table standar dengan ketentuan berikut:

- Pencarian (search) berbasis teks pada kolom relevan
- Filter kolom sesuai konteks data (kategori, status, tahun, jurusan)
- Pengurutan (sort) ascending/descending per kolom
- Pagination dengan pilihan jumlah baris per halaman
- Server-side processing untuk data bervolume besar agar performa tetap optimal
- Aksi baris (lihat detail, ubah, hapus, cetak) ditampilkan sebagai tombol/ikon pada setiap baris

## 14. Spesifikasi Cetak Dokumen (DomPDF)

Seluruh dokumen administratif dicetak melalui library **DomPDF** pada sisi backend Laravel:

| Dokumen | Sumber Data |
|---|---|
| Kartu Inventaris Barang (KIB) | Data aset per unit |
| Kartu Inventaris Ruangan (KIR) | Data aset per ruangan |
| Laporan Rekapitulasi Kondisi Aset | Agregat data aset (filter tahun/kategori) |
| Berita Acara Peminjaman/Pengembalian | Data transaksi peminjaman |

Layout dokumen menggunakan template HTML/Blade yang dirender DomPDF menjadi file PDF, mengikuti format administrasi sekolah (kop surat, nomor dokumen, tanda tangan).

## 15. Spesifikasi Import/Export Excel

| Fitur | Arah | Keterangan |
|---|---|---|
| Data Pengguna | Import | Template Excel berisi kolom nama, email, role; validasi duplikasi email |
| Data Aset | Import | Template Excel berisi kolom nama aset, kategori, penanggung jawab, lokasi, kondisi, jumlah, tahun |
| Data Aset | Export | Mengikuti filter yang aktif pada data table (kategori/tahun) |
| Data Peminjaman | Export | Mengikuti filter rentang tanggal dan status |
| Laporan Kerusakan | Export | Mengikuti filter status tindak lanjut |
| Laporan Rekapitulasi | Export | Alternatif format selain PDF |

Proses import divalidasi baris per baris; baris gagal ditampilkan ke Admin beserta pesan error tanpa membatalkan baris lain yang valid.

## 16. Gaya Desain Antarmuka (Vue 3)

Antarmuka MALEO dibangun dengan pendekatan **Vue 3 (Composition API)** melalui Inertia.js, dengan prinsip desain:

- Komponen reusable (data table, modal form, badge status, card statistik) agar konsisten di seluruh modul
- Reactive state management menggunakan Composition API (`ref`, `reactive`, `computed`) untuk interaksi form dan filter data table secara real-time
- Responsive layout agar dapat diakses via desktop maupun mobile, termasuk untuk keperluan scan QR Code via kamera
- Skema warna dan komponen mengikuti tema yang sudah ditetapkan sebelumnya (emerald/green) agar konsisten dengan landing page yang sudah dibangun
- Feedback UI (loading state, toast notification, konfirmasi aksi) pada setiap proses submit, import, export, dan cetak dokumen