<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Laporan Inventaris Aset</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 40px 28px 45px 28px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 7px;
            color: #000;
            line-height: 1.3;
        }

        /* ===== JUDUL DOKUMEN RESMI TENGAH ===== */
        .doc-header {
            text-align: center;
            margin: 8px 0 14px 0;
        }

        .doc-title {
            font-size: 13px;
            font-weight: bold;
            color: #000;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0;
        }

        .doc-subtitle {
            font-size: 9.5px;
            font-weight: bold;
            color: #000;
            text-transform: uppercase;
            margin: 2px 0 0 0;
        }

        .doc-meta {
            font-size: 8px;
            color: #333;
            margin: 2px 0 0 0;
        }

        .page-break {
            page-break-before: always;
        }

        /* ===== TABEL REGISTER ===== */
        table.reg {
            width: 100%;
            border-collapse: collapse;
        }

        table.reg thead {
            display: table-header-group;
        }

        table.reg tr {
            /* page-break-inside: avoid removed for performance */
        }

        table.reg th,
        table.reg td {
            border: 1px solid #000;
            padding: 3px 3px;
            font-size: 6.5px;
            vertical-align: middle;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        table.reg th {
            background: #fff;
            text-align: center;
            font-weight: bold;
            font-size: 7px;
            padding: 5px 2px;
        }

        table.reg th.yellow {
            background: #fff2cc;
        }

        /* baris penentu lebar kolom (tidak terlihat) */
        table.reg tr.sizer td {
            border: 0 !important;
            padding: 0 !important;
            height: 0;
            line-height: 0;
            font-size: 0;
        }

        /* baris nomor kolom */
        table.reg tr.numrow td {
            text-align: center;
            font-size: 6.5px;
            padding: 1px 2px;
        }

        table.reg td.c {
            text-align: center;
        }

        table.reg td.r {
            text-align: right;
        }

        table.reg td.l {
            text-align: left;
        }

        .photo-cell {
            padding: 0 !important;
            vertical-align: middle;
            text-align: center;
        }

        .photo {
            display: block;
            width: 70px;
            height: 70px;
            object-fit: cover;
            margin: auto;
        }

        .no-img {
            color: #94a3b8;
            font-size: 6px;
        }

        .low {
            color: #b91c1c;
            font-weight: bold;
        }

        .ok {
            color: #15803d;
            font-weight: bold;
        }

        .badge {
            display: inline;
            font-size: 7px;
            font-weight: bold;
            background: transparent !important;
            border: none !important;
            padding: 0 !important;
        }

        .b-green {
            color: #166534;
        }

        .b-amber {
            color: #92400e;
        }

        .b-red {
            color: #991b1b;
        }

        .section-heading {
            font-size: 8.5px;
            font-weight: bold;
            color: #000;
            text-transform: uppercase;
            margin: 10px 0 5px 0;
            letter-spacing: 0.3px;
        }

        .ttd-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            page-break-inside: avoid;
        }

        .ttd-table td {
            border: 0 !important;
            padding: 0;
            font-size: 7.5px;
            vertical-align: top;
            text-align: center;
        }
    </style>
</head>

<body>

    @php
        $rp = fn($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
        $tgl = fn($v) => $v ? \Carbon\Carbon::parse($v)->format('d/m/Y') : '-';
        $fmt = fn($v) => ucwords(str_replace('_', ' ', $v ?? ''));

        $totalAset = count($assets);
        $totalHabis = collect($assets)->where('jenis_aset', 'Barang Habis Pakai')->count();
        $totalModal = $totalAset - $totalHabis;

        $tampilan = $tampilan ?? 'register';

        $displayAssets = collect($assets);

        if ($totalHabis === 0 && $totalModal > 0 && $tampilan === 'nama') {
            $displayAssets = $displayAssets->groupBy(function ($item) {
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

                $regs = $items->pluck('nomor_register')->filter()->sort()->values();
                $first->nomor_register = $regs->count() > 1 ? $regs->first() . ' - ' . $regs->last() : ($regs->first() ?: '-');
                // Kode barang mengidentifikasikan 1 nama aset, jangan ditimpa dengan '-'
                $first->kode_aset = $first->kode_barang ? ($first->kode_barang . ' (' . $first->nomor_register . ')') : '-';
                return $first;
            })->values();
        }

        // Pisahkan berdasarkan jenis aset (logika kartu lama: Barang Habis Pakai vs Aset Modal)
        $modalAssets = $displayAssets->filter(fn($a) => ($a->jenis_aset ?? '') !== 'Barang Habis Pakai')->values();
        $habisAssets = $displayAssets->filter(fn($a) => ($a->jenis_aset ?? '') === 'Barang Habis Pakai')->values();

        // Gambar dokumentasi (URL atau file storage -> base64), dengan CACHING agar lebih cepat
        $imgCache = [];
        $getImg = function ($aset) use (&$imgCache) {
            if (!$aset->dokumentasi) {
                return null;
            }
            $dok = $aset->dokumentasi;
            if (isset($imgCache[$dok])) {
                return $imgCache[$dok];
            }
            if (filter_var($dok, FILTER_VALIDATE_URL)) {
                $imgCache[$dok] = $dok;
                return $dok;
            }
            $path = storage_path('app/public/' . $dok);
            if (file_exists($path)) {
                $ext = pathinfo($path, PATHINFO_EXTENSION) ?: 'jpeg';
                $base64 = 'data:image/' . $ext . ';base64,' . base64_encode(file_get_contents($path));
                $imgCache[$dok] = $base64;
                return $base64;
            }
            $imgCache[$dok] = null;
            return null;
        };

        // Lebar kolom (%) tabel Aset Modal: 19 kolom
        $wModal = [5.5, 6.5, 4.5, 7, 5, 4.5, 4, 6, 4.5, 4, 4.5, 4.5, 5, 5.5, 4.5, 3.5, 4, 4.5, 12.5];

        // Lebar kolom (%) tabel Barang Habis Pakai: 17 kolom
        $wHabis = [2.5, 6.5, 10.5, 5, 5, 4.5, 5, 5, 5.5, 5.5, 5, 4.5, 4.5, 5.5, 6, 7, 12.5];
    @endphp

    {{-- ===== SCRIPT NOMOR HALAMAN (dompdf) ===== --}}
    <script type="text/php">
    if (isset($pdf)) {
        $font = $fontMetrics->getFont("DejaVu Sans", "normal");
        $w = $pdf->get_width();
        $h = $pdf->get_height();
        $pdf->page_text(24, $h - 24, "Sistem MALEO - Laporan Inventaris Aset", $font, 8, [0.4, 0.45, 0.55]);
        $pdf->page_text($w - 110, $h - 24, "Halaman {PAGE_NUM} dari {PAGE_COUNT}", $font, 8, [0.4, 0.45, 0.55]);
    }
</script>

    {{-- ===== KOP SURAT ===== --}}
    @include('partials.kop-surat', ['landscape' => true])

    {{-- ===== JUDUL DOKUMEN RESMI TENGAH ===== --}}
    <div class="doc-header">
        @if($modalAssets->count() > 0 && $habisAssets->count() > 0)
            <h2 class="doc-title">BUKU INDUK INVENTARIS ASET &amp; BARANG HABIS PAKAI</h2>
        @elseif($habisAssets->count() > 0)
            <h2 class="doc-title">LAPORAN PERSEDIAAN BARANG HABIS PAKAI (BHP)</h2>
        @else
            <h2 class="doc-title">BUKU INDUK INVENTARIS ASET (KIB)</h2>
        @endif
        <p class="doc-subtitle">SMK NEGERI 1 GORONTALO</p>
        <p class="doc-meta">Tahun Anggaran {{ date('Y') }} &bull; Tanggal Cetak: {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}</p>
    </div>

    {{-- =====================================================================
         ASET MODAL (KIB)
         ===================================================================== --}}
    @if($modalAssets->count() > 0)
        @if($habisAssets->count() > 0)
            <div class="section-heading">A. ASET MODAL (KIB)</div>
        @endif

        @foreach($modalAssets->chunk(100) as $chunkIndex => $chunkAssets)
        <table class="reg" style="{{ $chunkIndex > 0 ? 'page-break-before: always;' : '' }}">
            <thead>
                <tr class="sizer">
                    @foreach($wModal as $w)
                        <td style="width: {{ $w }}%;"></td>
                    @endforeach
                </tr>

                <tr>
                    <th colspan="4">Penggolongan dan Kodefikasi Barang</th>
                    <th rowspan="2">Spesifikasi</th>
                    <th rowspan="2">Merek</th>
                    <th rowspan="2">Kategori</th>
                    <th rowspan="2">Nilai Perolehan</th>
                    <th rowspan="2">Volume</th>
                    <th rowspan="2">Tahun</th>
                    <th rowspan="2">Cara Perolehan</th>
                    <th rowspan="2">Status</th>
                    <th rowspan="2">Keterangan</th>
                    <th rowspan="2" class="yellow">Penanggung Jawab</th>
                    <th rowspan="2" class="yellow">Ruangan</th>
                    <th rowspan="2" class="yellow">No. BA</th>
                    <th rowspan="2" class="yellow">Kondisi Barang</th>
                    <th rowspan="2" class="yellow">Catatan Lapangan</th>
                    <th rowspan="2" class="yellow">Dokumentasi</th>
                </tr>
                <tr>
                    <th>Kode Aset</th>
                    <th>Kode Barang</th>
                    <th>No. Register</th>
                    <th>Nama Barang</th>
                </tr>
                <tr class="numrow">
                    @for($n = 1; $n <= count($wModal); $n++)
                        <td>{{ $n }}</td>
                    @endfor
                </tr>
            </thead>

            <tbody>
                @foreach($chunkAssets as $aset)
                    @php
                        $imgSrc = $getImg($aset);
                    @endphp

                    <tr>
                        {{-- Penggolongan dan Kodefikasi Barang --}}
                        <td class="c">{{ $aset->kode_aset ?? '-' }}</td>
                        <td class="c">{{ $aset->kode_barang ?? '-' }}</td>
                        <td class="c">{{ $aset->nomor_register ?? '-' }}</td>
                        <td class="l"><strong>{{ $aset->nama_aset }}</strong></td>

                        {{-- Identitas --}}
                        <td class="l">{{ $aset->spesifikasi ?: '-' }}</td>
                        <td class="l">{{ $aset->merk ?? $aset->merek_tipe ?? '-' }}</td>
                        <td class="l">{{ $aset->kategori ?? '-' }}</td>

                        {{-- Perolehan & Nilai --}}
                        <td class="r">{{ isset($aset->is_grouped) ? $rp($aset->total_nilai_perolehan) : $rp($aset->harga_satuan_perolehan ?? $aset->harga_perolehan ?? 0) }}</td>
                        <td class="c">{{ isset($aset->is_grouped) ? $aset->jumlah_unit : ($aset->jumlah ?? 1) }} {{ $aset->satuan ?? 'Unit' }}</td>
                        <td class="c">{{ $aset->tahun_pengadaan ?? '-' }}</td>
                        <td class="c">{{ $aset->cara_perolehan ?? $aset->sumber_dana ?? '-' }}</td>
                        <td class="c">{{ $fmt($aset->status ?? 'Tersedia') }}</td>
                        <td class="l">{{ $aset->keterangan ?: '-' }}</td>

                        {{-- Kolom kuning: lokasi & penanggung jawab --}}
                        <td class="c">{{ $aset->penanggung_jawab ?? '-' }}</td>
                        <td class="c">{{ isset($aset->is_grouped) ? $aset->nama_ruangan_display : ($aset->ruangan->nama_ruangan ?? '-') }}</td>
                        <td class="c">{{ $aset->ba ?? '-' }}</td>
                        <td class="c">{{ $fmt($aset->kondisi_barang ?? $aset->kondisi ?? 'Baik') }}</td>
                        <td class="l">{{ $aset->catatan_lapangan ?: '-' }}</td>
                        <td class="c">
                            @if($imgSrc)
                                <img class="photo" src="{{ $imgSrc }}" alt="Dokumentasi">
                            @else
                                <span class="no-img">Tidak Ada Gambar</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @endforeach
    @endif

    {{-- =====================================================================
         BARANG HABIS PAKAI
         ===================================================================== --}}
    @if($habisAssets->count() > 0)
        <div class="{{ $modalAssets->count() > 0 ? 'page-break' : '' }}">
            @if($modalAssets->count() > 0)
                <div class="section-heading">B. BARANG HABIS PAKAI</div>
            @endif

            @foreach($habisAssets->chunk(100) as $chunkIndex => $chunkAssets)
            <table class="reg" style="{{ $chunkIndex > 0 ? 'page-break-before: always;' : '' }}">
                <thead>
                    <tr class="sizer">
                        @foreach($wHabis as $w)
                            <td style="width: {{ $w }}%;"></td>
                        @endforeach
                    </tr>

                    <tr>
                        <th>No.</th>
                        <th>Kode SKU</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Merek</th>
                        <th>Status</th>
                        <th>Jumlah Stok</th>
                        <th>Batas Minimum</th>
                        <th>Harga Satuan</th>
                        <th>Nilai Total</th>
                        <th>Suplier</th>
                        <th>Tgl. Masuk</th>
                        <th>Kedaluwarsa</th>
                        <th>Lokasi</th>
                        <th>Program Keahlian</th>
                        <th>Keterangan</th>
                        <th class="yellow">Dokumentasi</th>
                    </tr>
                    <tr class="numrow">
                        @for($n = 1; $n <= count($wHabis); $n++)
                            <td>{{ $n }}</td>
                        @endfor
                    </tr>
                </thead>

                <tbody>
                    @foreach($chunkAssets as $index => $aset)
                        @php
                            $imgSrc = $getImg($aset);
                            $stokRendah = ($aset->jumlah ?? 0) <= ($aset->batas_stok_minimum ?? 0);
                            $badgeClass = $stokRendah ? 'b-red' : 'b-green';
                            $badgeText = $stokRendah ? 'Stok Menipis' : 'Stok Aman';
                        @endphp

                        <tr>
                            <td class="c">{{ $index + 1 }}</td>
                            <td class="c">{{ $aset->kode_barang ?? $aset->kode_aset ?? '-' }}</td>
                            <td class="l"><strong>{{ $aset->nama_aset }}</strong></td>
                            <td class="l">{{ $aset->kategori ?? '-' }}</td>
                            <td class="l">{{ $aset->merk ?? $aset->merek_tipe ?? '-' }}</td>
                            <td class="c">{{ $fmt($aset->status ?? 'Tersedia') }}</td>
                            <td class="c {{ $stokRendah ? 'low' : 'ok' }}">{{ $aset->jumlah ?? 1 }} {{ $aset->satuan ?? 'Unit' }}</td>
                            <td class="c">{{ $aset->batas_stok_minimum ?? 0 }} {{ $aset->satuan ?? '' }}</td>
                            <td class="r">{{ $rp($aset->harga_satuan_perolehan ?? $aset->harga_perolehan ?? 0) }}</td>
                            <td class="r">{{ $rp($aset->nilai_perolehan ?? (($aset->harga_satuan_perolehan ?? 0) * ($aset->jumlah ?? 1))) }}</td>
                            <td class="l">{{ $aset->cara_perolehan ?? $aset->sumber_dana ?? '-' }}</td>
                            <td class="c">{{ $tgl($aset->tanggal_perolehan) }}</td>
                            <td class="c">{{ $tgl($aset->tanggal_kadaluarsa) }}</td>
                            <td class="c">{{ $aset->ruangan->nama_ruangan ?? '-' }}</td>
                            <td class="l">{{ $aset->programKeahlian->nama_program_keahlian ?? '-' }}</td>
                            <td class="l">{{ $aset->keterangan ?? '-' }}</td>
                            <td class="photo-cell">
                                @if($imgSrc)
                                    <img class="photo" src="{{ $imgSrc }}" alt="Dokumentasi">
                                @else
                                    <span class="no-img">Tidak Ada Gambar</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @endforeach
        </div>
    @endif

    {{-- ===== BLOK TANDA TANGAN RESMI ===== --}}
    <div style="margin-top: 25px; page-break-inside: avoid;">
        <table class="ttd-table" style="width: 100%;">
            <tr>
                <td style="width: 60%;"></td>
                <td style="width: 40%; text-align: center;">
                    Gorontalo, {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}<br>
                    <strong>Waka Sarana &amp; Prasarana</strong>
                    <div style="height: 48px; margin: 4px auto; text-align: center;">
                        {!! \App\Services\QrCodeService::generateWakaQrHtml('inventaris-aset') !!}
                    </div>
                    <strong><u>Sendy Trias Nugraha, S.Kom</u></strong><br>
                    NIP. 198301042015021001
                </td>
            </tr>
        </table>
    </div>

</body>

</html>