<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body>
    @php
        $tglCetak = \Carbon\Carbon::now()->translatedFormat('d F Y');
        $namaUser = auth()->user()?->name ?? 'Pengurus Barang Sarpras';
        
        $totalUnit = $assets->sum(fn($a) => $a->is_grouped ?? false ? ($a->jumlah_unit ?? 1) : (int)($a->jumlah ?? 1));
        $totalNilai = $assets->sum(fn($a) => $a->is_grouped ?? false ? ($a->total_nilai_perolehan ?? 0) : (float)($a->nilai_perolehan ?: (($a->harga_satuan_perolehan ?: 0) * ($a->jumlah ?: 1))));
        $totalCols = $isHabisPakai ? 18 : 19;
    @endphp

    <table>
        <thead>
            <!-- Header Judul Resmi Lembaran Cetak (Hanya Tulisan Saja di Tengah) -->
            <tr>
                <th colspan="{{ $totalCols }}" style="font-size: 14pt; font-weight: bold; text-align: center;">
                    {{ $isHabisPakai ? 'LAPORAN PERSEDIAAN BARANG HABIS PAKAI (BHP)' : 'BUKU INDUK INVENTARIS ASET (KIB)' }}
                </th>
            </tr>
            <tr>
                <th colspan="{{ $totalCols }}" style="font-size: 11pt; font-weight: bold; text-align: center;">
                    SMK NEGERI 1 GORONTALO
                </th>
            </tr>
            <tr>
                <th colspan="{{ $totalCols }}" style="font-size: 9pt; color: #333333; text-align: center;">
                    Tahun Anggaran {{ date('Y') }} &bull; Tanggal Cetak: {{ $tglCetak }}
                </th>
            </tr>
            <tr>
                <th colspan="{{ $totalCols }}"></th>
            </tr>

            @if(!$isHabisPakai)
                <!-- ==================== TABEL ASET MODAL (KIB) 19 KOLOM ==================== -->
                <tr style="background-color: #ffffff; font-weight: bold; text-align: center;">
                    <th colspan="4" style="border: 1px solid #000; text-align: center; vertical-align: middle; background-color: #f8fafc;">
                        Penggolongan dan Kodefikasi Barang
                    </th>
                    <th rowspan="2" style="border: 1px solid #000; text-align: center; vertical-align: middle;">Spesifikasi</th>
                    <th rowspan="2" style="border: 1px solid #000; text-align: center; vertical-align: middle;">Merek / Tipe</th>
                    <th rowspan="2" style="border: 1px solid #000; text-align: center; vertical-align: middle;">Kategori</th>
                    <th rowspan="2" style="border: 1px solid #000; text-align: center; vertical-align: middle;">Nilai Perolehan (Rp)</th>
                    <th rowspan="2" style="border: 1px solid #000; text-align: center; vertical-align: middle;">Volume</th>
                    <th rowspan="2" style="border: 1px solid #000; text-align: center; vertical-align: middle;">Tahun</th>
                    <th rowspan="2" style="border: 1px solid #000; text-align: center; vertical-align: middle;">Cara Perolehan</th>
                    <th rowspan="2" style="border: 1px solid #000; text-align: center; vertical-align: middle;">Status</th>
                    <th rowspan="2" style="border: 1px solid #000; text-align: center; vertical-align: middle;">Keterangan</th>
                    <th rowspan="2" style="border: 1px solid #000; text-align: center; vertical-align: middle; background-color: #fff2cc;">Penanggung Jawab</th>
                    <th rowspan="2" style="border: 1px solid #000; text-align: center; vertical-align: middle; background-color: #fff2cc;">Ruangan</th>
                    <th rowspan="2" style="border: 1px solid #000; text-align: center; vertical-align: middle; background-color: #fff2cc;">No. BA</th>
                    <th rowspan="2" style="border: 1px solid #000; text-align: center; vertical-align: middle; background-color: #fff2cc;">Kondisi Barang</th>
                    <th rowspan="2" style="border: 1px solid #000; text-align: center; vertical-align: middle; background-color: #fff2cc;">Catatan Lapangan</th>
                    <th rowspan="2" style="border: 1px solid #000; text-align: center; vertical-align: middle; background-color: #fff2cc;">Dokumentasi</th>
                </tr>
                <tr style="background-color: #f8fafc; font-weight: bold; text-align: center;">
                    <th style="border: 1px solid #000; text-align: center;">Kode Aset</th>
                    <th style="border: 1px solid #000; text-align: center;">Kode Barang</th>
                    <th style="border: 1px solid #000; text-align: center;">No. Register</th>
                    <th style="border: 1px solid #000; text-align: center;">Nama Barang</th>
                </tr>

                <!-- Penomoran Kolom 1 sampai 19 -->
                <tr style="background-color: #f1f5f9; font-size: 8pt; text-align: center;">
                    @for($n = 1; $n <= 19; $n++)
                        <th style="border: 1px solid #000; text-align: center;">{{ $n }}</th>
                    @endfor
                </tr>
            @else
                <!-- ==================== TABEL BARANG HABIS PAKAI 18 KOLOM ==================== -->
                <tr style="background-color: #ffffff; font-weight: bold; text-align: center;">
                    <th style="border: 1px solid #000; text-align: center; vertical-align: middle;">No.</th>
                    <th style="border: 1px solid #000; text-align: center; vertical-align: middle;">Kode SKU</th>
                    <th style="border: 1px solid #000; text-align: center; vertical-align: middle;">Nama Barang</th>
                    <th style="border: 1px solid #000; text-align: center; vertical-align: middle;">Kategori</th>
                    <th style="border: 1px solid #000; text-align: center; vertical-align: middle;">Merek</th>
                    <th style="border: 1px solid #000; text-align: center; vertical-align: middle;">Status</th>
                    <th style="border: 1px solid #000; text-align: center; vertical-align: middle;">Jumlah Stok</th>
                    <th style="border: 1px solid #000; text-align: center; vertical-align: middle;">Batas Minimum</th>
                    <th style="border: 1px solid #000; text-align: center; vertical-align: middle;">Harga Satuan (Rp)</th>
                    <th style="border: 1px solid #000; text-align: center; vertical-align: middle;">Nilai Total (Rp)</th>
                    <th style="border: 1px solid #000; text-align: center; vertical-align: middle;">Suplier / Sumber</th>
                    <th style="border: 1px solid #000; text-align: center; vertical-align: middle;">Tgl. Masuk</th>
                    <th style="border: 1px solid #000; text-align: center; vertical-align: middle;">Kedaluwarsa</th>
                    <th style="border: 1px solid #000; text-align: center; vertical-align: middle;">Lokasi</th>
                    <th style="border: 1px solid #000; text-align: center; vertical-align: middle;">Program Keahlian</th>
                    <th style="border: 1px solid #000; text-align: center; vertical-align: middle;">Keterangan</th>
                    <th style="border: 1px solid #000; text-align: center; vertical-align: middle; background-color: #fff2cc;">Dokumentasi</th>
                </tr>
                <!-- Penomoran Kolom 1 sampai 17 -->
                <tr style="background-color: #f1f5f9; font-size: 8pt; text-align: center;">
                    @for($n = 1; $n <= 17; $n++)
                        <th style="border: 1px solid #000; text-align: center;">{{ $n }}</th>
                    @endfor
                </tr>
            @endif
        </thead>
        <tbody>
            @if(!$isHabisPakai)
                @foreach($assets as $aset)
                    @php
                        $isGrouped = $aset->is_grouped ?? false;
                        $volume = $isGrouped ? ($aset->jumlah_unit ?? 1) : (int)($aset->jumlah ?? 1);
                        $satuan = $aset->satuan ?: 'Unit';
                        $hargaSatuan = $aset->harga_satuan_perolehan ?: ($aset->harga_perolehan ?: 0);
                        $nilai = $isGrouped ? ($aset->total_nilai_perolehan ?? 0) : ($aset->nilai_perolehan ?: ($hargaSatuan * $volume));
                        $kondisi = $aset->kondisi_barang ?: ucwords(str_replace('_', ' ', $aset->kondisi ?? 'Baik'));
                        $ruanganName = $isGrouped ? ($aset->nama_ruangan_display ?? '-') : ($aset->ruangan->nama_ruangan ?? '-');
                        $dokUrl = $aset->dokumentasi ? (filter_var($aset->dokumentasi, FILTER_VALIDATE_URL) ? $aset->dokumentasi : url('storage/' . $aset->dokumentasi)) : null;
                    @endphp
                    <tr>
                        <td style="border: 1px solid #000; text-align: center;">{{ $aset->kode_aset ?? '-' }}</td>
                        <td style="border: 1px solid #000; text-align: center;">{{ $aset->kode_barang ?? '-' }}</td>
                        <td style="border: 1px solid #000; text-align: center;">{{ $aset->nomor_register ?? '-' }}</td>
                        <td style="border: 1px solid #000; font-weight: bold;">{{ $aset->nama_aset }}</td>
                        <td style="border: 1px solid #000;">{{ $aset->spesifikasi ?: '-' }}</td>
                        <td style="border: 1px solid #000;">{{ $aset->merek_tipe ?: ($aset->merk ?: '-') }}</td>
                        <td style="border: 1px solid #000; text-align: center;">{{ $aset->kategori ?: '-' }}</td>
                        <td style="border: 1px solid #000; text-align: right;">{{ (float)$nilai }}</td>
                        <td style="border: 1px solid #000; text-align: center;">{{ $volume }} {{ $satuan }}</td>
                        <td style="border: 1px solid #000; text-align: center;">{{ $aset->tahun_pengadaan ?: '-' }}</td>
                        <td style="border: 1px solid #000; text-align: center;">{{ $aset->cara_perolehan ?: ($aset->sumber_dana ?: '-') }}</td>
                        <td style="border: 1px solid #000; text-align: center;">{{ ucwords(str_replace('_', ' ', $aset->status ?: 'tersedia')) }}</td>
                        <td style="border: 1px solid #000;">{{ $aset->keterangan ?: '-' }}</td>
                        <td style="border: 1px solid #000; text-align: center; background-color: #fffdf5;">{{ $aset->penanggung_jawab ?: '-' }}</td>
                        <td style="border: 1px solid #000; text-align: center; background-color: #fffdf5;">{{ $ruanganName }}</td>
                        <td style="border: 1px solid #000; text-align: center; background-color: #fffdf5;">{{ $aset->ba ?: '-' }}</td>
                        <td style="border: 1px solid #000; text-align: center; background-color: #fffdf5;">{{ $kondisi }}</td>
                        <td style="border: 1px solid #000; background-color: #fffdf5;">{{ $aset->catatan_lapangan ?: '-' }}</td>
                        <td style="border: 1px solid #000; text-align: center; background-color: #fffdf5;">
                            @if($dokUrl)
                                <a href="{{ $dokUrl }}">{{ $dokUrl }}</a>
                            @else
                                Tidak Ada Gambar
                            @endif
                        </td>
                    </tr>
                @endforeach

                <!-- Baris Total Aset Modal (19 Kolom) -->
                <tr style="background-color: #f8fafc; font-weight: bold;">
                    <td colspan="7" style="border: 1px solid #000; text-align: right; padding: 6px;">TOTAL REKAPITULASI KESELURUHAN:</td>
                    <td style="border: 1px solid #000; text-align: right;">{{ (float)$totalNilai }}</td>
                    <td style="border: 1px solid #000; text-align: center;">{{ $totalUnit }}</td>
                    <td colspan="10" style="border: 1px solid #000;"></td>
                </tr>
            @else
                @foreach($assets as $index => $aset)
                    @php
                        $harga = (float)($aset->harga_satuan_perolehan ?: ($aset->harga_perolehan ?: 0));
                        $total = (float)($aset->nilai_perolehan ?: ($harga * ($aset->jumlah ?: 1)));
                        $stokRendah = ($aset->jumlah ?? 0) <= ($aset->batas_stok_minimum ?? 0);
                        $statusStok = $stokRendah ? 'Stok Menipis' : 'Stok Aman';
                        $tglMasuk = $aset->tanggal_perolehan ? \Carbon\Carbon::parse($aset->tanggal_perolehan)->format('d/m/Y') : '-';
                        $tglKadaluarsa = $aset->tanggal_kadaluarsa ? \Carbon\Carbon::parse($aset->tanggal_kadaluarsa)->format('d/m/Y') : '-';
                        $dokUrl = $aset->dokumentasi ? (filter_var($aset->dokumentasi, FILTER_VALIDATE_URL) ? $aset->dokumentasi : url('storage/' . $aset->dokumentasi)) : null;
                    @endphp
                    <tr>
                        <td style="border: 1px solid #000; text-align: center;">{{ $index + 1 }}</td>
                        <td style="border: 1px solid #000; text-align: center;">{{ $aset->kode_barang ?? ($aset->kode_aset ?? '-') }}</td>
                        <td style="border: 1px solid #000; font-weight: bold;">{{ $aset->nama_aset }}</td>
                        <td style="border: 1px solid #000;">{{ $aset->kategori ?? '-' }}</td>
                        <td style="border: 1px solid #000;">{{ $aset->merk ?? ($aset->merek_tipe ?? '-') }}</td>
                        <td style="border: 1px solid #000; text-align: center;">{{ ucwords(str_replace('_', ' ', $aset->status ?: 'tersedia')) }}</td>
                        <td style="border: 1px solid #000; text-align: center;">{{ $aset->jumlah ?? 1 }} {{ $aset->satuan ?? 'Unit' }}</td>
                        <td style="border: 1px solid #000; text-align: center;">{{ $aset->batas_stok_minimum ?? 0 }} {{ $aset->satuan ?? '' }}</td>
                        <td style="border: 1px solid #000; text-align: right;">{{ $harga }}</td>
                        <td style="border: 1px solid #000; text-align: right;">{{ $total }}</td>
                        <td style="border: 1px solid #000;">{{ $aset->cara_perolehan ?: ($aset->sumber_dana ?: '-') }}</td>
                        <td style="border: 1px solid #000; text-align: center;">{{ $tglMasuk }}</td>
                        <td style="border: 1px solid #000; text-align: center;">{{ $tglKadaluarsa }}</td>
                        <td style="border: 1px solid #000; text-align: center;">{{ $aset->ruangan->nama_ruangan ?? '-' }}</td>
                        <td style="border: 1px solid #000;">{{ $aset->programKeahlian->nama_program_keahlian ?? '-' }}</td>
                        <td style="border: 1px solid #000;">{{ $aset->keterangan ?? '-' }}</td>
                        <td style="border: 1px solid #000; text-align: center; background-color: #fffdf5;">
                            @if($dokUrl)
                                <a href="{{ $dokUrl }}">{{ $dokUrl }}</a>
                            @else
                                Tidak Ada Gambar
                            @endif
                        </td>
                    </tr>
                @endforeach

                <!-- Baris Total BHP (18 Kolom) -->
                <tr style="background-color: #f8fafc; font-weight: bold;">
                    <td colspan="6" style="border: 1px solid #000; text-align: right; padding: 6px;">TOTAL REKAPITULASI:</td>
                    <td style="border: 1px solid #000; text-align: center;">{{ $totalUnit }}</td>
                    <td colspan="3" style="border: 1px solid #000;"></td>
                    <td style="border: 1px solid #000; text-align: right;">{{ (float)$totalNilai }}</td>
                    <td colspan="7" style="border: 1px solid #000;"></td>
                </tr>
            @endif

            <tr>
                <th colspan="{{ $totalCols }}"></th>
            </tr>
            <tr>
                <th colspan="{{ $totalCols }}"></th>
            </tr>

            <!-- Blok Tanda Tangan Resmi Sesuai Format Lembaran Resmi -->
            <tr>
                <td colspan="{{ $totalCols - 5 }}"></td>
                <td colspan="5" style="text-align: center;">Gorontalo, {{ $tglCetak }}</td>
            </tr>
            <tr>
                <td colspan="{{ $totalCols - 5 }}"></td>
                <td colspan="5" style="text-align: center; font-weight: bold;">Waka Sarana &amp; Prasarana</td>
            </tr>
            <tr>
                <td colspan="{{ $totalCols - 5 }}"></td>
                <td colspan="5" style="text-align: center; height: 55px; vertical-align: middle;">
                    <img src="{{ public_path('ttd waka sarpras/ttd sendy trias nugraha_wakasarpras.png') }}" width="110" height="50" />
                </td>
            </tr>
            <tr>
                <td colspan="{{ $totalCols - 5 }}"></td>
                <td colspan="5" style="text-align: center; font-weight: bold; text-decoration: underline;">
                    Sendy Trias Nugraha, S.Kom
                </td>
            </tr>
            <tr>
                <td colspan="{{ $totalCols - 5 }}"></td>
                <td colspan="5" style="text-align: center;">NIP. 198301042015021001</td>
            </tr>
        </tbody>
    </table>
</body>
</html>
