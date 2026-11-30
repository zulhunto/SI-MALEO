<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $doc['judul'] }} - {{ $doc['nomor'] }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800" rel="stylesheet" />
    <style>
        /* Standar Ukuran Kertas Cetak A4 Portrait */
        @page {
            size: A4 portrait;
            margin: 8mm 15mm 8mm 15mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            background-color: #f1f5f9;
            font-family: 'Times New Roman', Times, serif;
            font-size: 12px;
            color: #000;
            line-height: 1.15;
        }

        /* Toolbar Layar (Disembunyikan saat mencetak) */
        .no-print-toolbar {
            position: sticky;
            top: 0;
            z-index: 100;
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 10px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-family: 'Plus Jakarta Sans', sans-serif;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .toolbar-info {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 12px;
            color: #475569;
        }

        .toolbar-badge {
            background-color: #f1f5f9;
            border: 1px solid #cbd5e1;
            padding: 3px 8px;
            border-radius: 6px;
            font-weight: 700;
            color: #1e293b;
        }

        .toolbar-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .toolbar-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.15s ease;
        }

        .btn-primary {
            background-color: #499a13;
            color: #ffffff;
            border: none;
        }
        .btn-primary:hover {
            background-color: #3d8210;
        }

        .btn-secondary {
            background-color: #ffffff;
            color: #475569;
            border: 1px solid #cbd5e1;
        }
        .btn-secondary:hover {
            background-color: #f8fafc;
        }

        /* Lembar Dokumen Kertas di Layar */
        .paper-sheet {
            max-width: 210mm;
            margin: 16px auto;
            background: #ffffff;
            padding: 14mm 16mm 14mm 16mm;
            box-shadow: 0 4px 16px rgba(0,0,0,0.08);
            border-radius: 4px;
        }

        .document-title {
            text-align: center;
            margin: 10px 0 10px;
        }

        .document-title h3 {
            margin: 0;
            font-size: 15px;
            font-weight: bold;
            text-decoration: underline;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .document-title p {
            margin: 2px 0 0;
            font-size: 13px;
            font-weight: bold;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .document-no {
            margin: 2px 0 0;
            font-size: 11.5px;
            font-weight: bold;
            letter-spacing: 0.5px;
        }

        .content {
            margin-bottom: 14px;
            text-align: justify;
        }

        .content p {
            margin: 8px 0;
            text-indent: 40px;
            font-size: 12px;
            line-height: 1.15;
        }

        .party-info {
            margin: 10px 0;
        }

        .party-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4px;
        }

        .party-table td {
            padding: 2.5px 0;
            vertical-align: top;
            font-size: 12.5px;
            line-height: 1.15;
        }

        .party-label {
            width: 140px;
        }

        .party-separator {
            width: 15px;
            text-align: center;
        }

        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin: 12px 0;
        }

        table.data-table th,
        table.data-table td {
            border: 1px solid #000;
            padding: 6px 8px;
            font-size: 12px;
            vertical-align: middle;
        }

        table.data-table th {
            font-weight: bold;
            text-align: center;
            background-color: #f2f2f2;
            text-transform: uppercase;
        }

        .sub-spec {
            font-size: 11px;
            color: #475569;
            margin-top: 1px;
        }

        .signatures {
            margin-top: 20px;
            width: 100%;
            page-break-inside: avoid;
        }

        .signatures table {
            width: 100%;
            text-align: center;
            border-collapse: collapse;
        }

        .signatures td {
            width: 50%;
            vertical-align: top;
            font-size: 12.5px;
            padding: 0;
        }

        .signatures p {
            line-height: 1.15;
            margin: 1px 0;
        }

        .sign-name {
            font-weight: bold;
        }

        .sig-nip {
            font-size: 11px;
        }

        .bast-qr-box {
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 2px auto;
        }

        .bast-qr-box svg,
        .bast-qr-box img {
            width: 44px !important;
            height: 44px !important;
            max-width: 44px !important;
            max-height: 44px !important;
            display: block !important;
            margin: 0 auto !important;
            object-fit: contain;
        }

        .text-center {
            text-align: center;
        }

        .font-bold {
            font-weight: bold;
        }

        .no-indent {
            text-indent: 0 !important;
            margin: 0 !important;
        }

        @media print {
            html, body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
                font-size: 12px !important;
                line-height: 1.15 !important;
            }
            .no-print, .no-print-toolbar {
                display: none !important;
            }
            .paper-sheet {
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
                border: none !important;
                border-radius: 0 !important;
                max-width: 100% !important;
                min-height: auto !important;
                width: 100% !important;
            }
            .signatures {
                page-break-inside: avoid !important;
            }
        }
    </style>
</head>
<body>

    <!-- Toolbar Layar Kontrol Print Preview -->
    <div class="no-print-toolbar no-print">
        <div class="toolbar-info">
            <span class="toolbar-badge">Ukuran: A4 Portrait</span>
            <span>Dokumen: <strong>{{ $doc['nomor'] }}</strong> ({{ $doc['tipeLabel'] }})</span>
        </div>
        <div class="toolbar-actions">
            <a href="{{ route('laporan.berita-acara.pdf', ['doc_id' => $doc['id']]) }}" class="toolbar-btn btn-secondary">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Unduh PDF
            </a>
            <button onclick="window.print()" class="toolbar-btn btn-primary">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                Cetak Dokumen
            </button>
            <button onclick="window.close()" class="toolbar-btn btn-secondary">
                Tutup Tab
            </button>
        </div>
    </div>

    <!-- Lembar Dokumen Kertas -->
    <div class="paper-sheet">
        @include('partials.kop-surat')

        <div class="document-title">
            <h3>{{ $doc['judul_utama'] ?? 'BERITA ACARA' }}</h3>
            @if(!empty($doc['sub_judul']))
                <p>{{ $doc['sub_judul'] }}</p>
            @endif
            <div class="document-no">
                {{ $doc['tipe'] === 'mutasi' ? 'NOMOR: ' . $doc['nomor'] : 'Nomor: ' . $doc['nomor'] }}
            </div>
        </div>

        <div class="content">
            @if($doc['tipe'] === 'mutasi')
                <p>
                    Pada hari ini 
                    <strong>{{ $doc['hari'] ?? 'Senin' }}</strong>, 
                    tanggal <strong>{{ $doc['tgl_angka'] ?? '01' }}</strong> 
                    bulan <strong>{{ $doc['bulan'] ?? 'Januari' }}</strong> 
                    tahun <strong>{{ $doc['tahun'] ?? date('Y') }}</strong>, 
                    bertempat di SMK Negeri 1 Gorontalo, kami yang bertanda tangan di bawah ini:
                </p>
            @else
                <p>
                    Kami yang bertanda tangan dibawah ini, pada hari ini 
                    <strong>{{ $doc['hari'] ?? 'Senin' }}</strong> 
                    Tanggal <strong>{{ $doc['tgl_angka'] ?? '01' }}</strong> 
                    Bulan <strong>{{ $doc['bulan'] ?? 'Januari' }}</strong> 
                    Tahun <strong>{{ $doc['tahun'] ?? date('Y') }}</strong> :
                </p>
            @endif

            <!-- Format Isian Para Pihak (Standard Vertikal Sesuai Distribusi, Mutasi & BHP) -->
            <div class="party-info">
                <!-- PIHAK PERTAMA -->
                <table class="party-table">
                    <tr>
                        <td class="party-label">Nama</td>
                        <td class="party-separator">:</td>
                        <td><strong>{{ $doc['pihak_penyerah']['nama'] }}</strong></td>
                    </tr>
                    @if(!empty($doc['pihak_penyerah']['nip']) && $doc['pihak_penyerah']['nip'] !== '-')
                    <tr>
                        <td class="party-label">NIP</td>
                        <td class="party-separator">:</td>
                        <td>{{ $doc['pihak_penyerah']['nip'] }}</td>
                    </tr>
                    @endif
                    <tr>
                        <td class="party-label">Jabatan</td>
                        <td class="party-separator">:</td>
                        <td>{{ $doc['pihak_penyerah']['jabatan'] }}</td>
                    </tr>
                    @if(!empty($doc['pihak_penyerah']['unit']))
                    <tr>
                        <td class="party-label">{{ $doc['pihak_penyerah']['unit_label'] ?? ($doc['tipe'] === 'mutasi' ? 'Ruangan Asal' : 'Unit Kerja') }}</td>
                        <td class="party-separator">:</td>
                        <td>{{ $doc['pihak_penyerah']['unit'] }}</td>
                    </tr>
                    @endif
                    <tr>
                        <td colspan="3" style="padding-top: 3px;">
                            Selanjutnya disebut sebagai <strong>{{ $doc['pihak_penyerah']['sebutan'] ?? 'PIHAK PERTAMA' }}</strong>
                        </td>
                    </tr>
                </table>

                <!-- PIHAK KEDUA -->
                <table class="party-table" style="margin-top: 8px;">
                    <tr>
                        <td class="party-label">Nama {{ $doc['tipe'] === 'pengeluaran_bhp' ? 'Penerima' : '' }}</td>
                        <td class="party-separator">:</td>
                        <td><strong>{{ $doc['pihak_penerima']['nama'] }}</strong></td>
                    </tr>
                    @if(!empty($doc['pihak_penerima']['nip']) && $doc['pihak_penerima']['nip'] !== '-')
                    <tr>
                        <td class="party-label">NIP / Identitas</td>
                        <td class="party-separator">:</td>
                        <td>{{ $doc['pihak_penerima']['nip'] }}</td>
                    </tr>
                    @endif
                    <tr>
                        <td class="party-label">Jabatan {{ $doc['tipe'] === 'pengeluaran_bhp' ? '/ Status' : '' }}</td>
                        <td class="party-separator">:</td>
                        <td>{{ $doc['pihak_penerima']['jabatan'] }}</td>
                    </tr>
                    @if(!empty($doc['pihak_penerima']['unit']))
                    <tr>
                        <td class="party-label">{{ $doc['pihak_penerima']['unit_label'] ?? ($doc['tipe'] === 'mutasi' ? 'Ruangan Tujuan' : ($doc['tipe'] === 'pengeluaran_bhp' ? 'Keperluan / Keterangan' : 'Lokasi / Ruangan')) }}</td>
                        <td class="party-separator">:</td>
                        <td>{{ $doc['pihak_penerima']['unit'] }}</td>
                    </tr>
                    @endif
                    <tr>
                        <td colspan="3" style="padding-top: 3px;">
                            Selanjutnya disebut sebagai <strong>{{ $doc['pihak_penerima']['sebutan'] ?? 'PIHAK KEDUA' }}</strong>
                        </td>
                    </tr>
                </table>
            </div>

            <!-- Kalimat Serah Terima Barang / Transisi -->
            <p class="no-indent" style="text-indent: 40px !important;">
                {{ $doc['transisi'] ?? 'PIHAK PERTAMA menyerahkan barang kepada PIHAK KEDUA, dan PIHAK KEDUA menyatakan telah menerima barang dari PIHAK PERTAMA berupa daftar terlampir :' }}
            </p>

            {{-- ================= TABEL 1: MUTASI ASET ================= --}}
            @if($doc['tipe'] === 'mutasi')
                <table class="data-table">
                    <thead>
                        <tr>
                            <th style="width: 5%;">No.</th>
                            <th style="width: 20%;">Kode Aset</th>
                            <th style="width: 32%;">Nama Barang &amp; Spesifikasi</th>
                            <th style="width: 17%;">Ruangan Asal</th>
                            <th style="width: 17%;">Ruangan Tujuan</th>
                            <th style="width: 9%;">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($doc['items'] as $item)
                        <tr>
                            <td class="text-center">{{ $item['no'] }}</td>
                            <td style="font-family: monospace; font-size: 11px;">{{ $item['kode'] }}</td>
                            <td>
                                <strong>{{ $item['nama'] }}</strong>
                                @if(!empty($item['spesifikasi']) && $item['spesifikasi'] !== '-')
                                    <div class="sub-spec">{{ $item['spesifikasi'] }}</div>
                                @endif
                            </td>
                            <td>{{ $item['ruangan_asal'] }}</td>
                            <td>{{ $item['ruangan_tujuan'] }}</td>
                            <td class="text-center font-bold">{{ $item['jumlah'] }} Unit</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>

            {{-- ================= TABEL 2: DISTRIBUSI ASET ================= --}}
            @elseif($doc['tipe'] === 'distribusi')
                <table class="data-table">
                    <thead>
                        <tr>
                            <th style="width: 6%;">No.</th>
                            <th style="width: 35%;">Nama Barang</th>
                            <th style="width: 25%;">Ruangan Tujuan</th>
                            <th style="width: 18%;">Kondisi</th>
                            <th style="width: 16%;">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($doc['items'] as $item)
                        <tr>
                            <td class="text-center">{{ $item['no'] }}</td>
                            <td>
                                <strong>{{ $item['nama'] }}</strong>
                                @if(!empty($item['kode']) && $item['kode'] !== '-')
                                    <div style="font-family: monospace; font-size: 10.5px; color: #475569;">{{ $item['kode'] }}</div>
                                @endif
                                @if(!empty($item['spesifikasi']) && $item['spesifikasi'] !== '-')
                                    <div class="sub-spec">{{ $item['spesifikasi'] }}</div>
                                @endif
                            </td>
                            <td>{{ $item['ruangan'] }}</td>
                            <td class="text-center">{{ $item['kondisi'] }}</td>
                            <td class="text-center font-bold">{{ $item['jumlah'] }} Unit</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>

            {{-- ================= TABEL 3: PENGELUARAN BHP ================= --}}
            @elseif($doc['tipe'] === 'pengeluaran_bhp')
                <table class="data-table">
                    <thead>
                        <tr>
                            <th style="width: 6%;">No.</th>
                            <th style="width: 42%;">Nama Barang Persediaan</th>
                            <th style="width: 22%;">Kategori</th>
                            <th style="width: 15%;">Jumlah</th>
                            <th style="width: 15%;">Satuan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($doc['items'] as $item)
                        <tr>
                            <td class="text-center">{{ $item['no'] }}</td>
                            <td>
                                <strong>{{ $item['nama'] }}</strong>
                                @if(!empty($item['spesifikasi']) && $item['spesifikasi'] !== '-')
                                    <div class="sub-spec">{{ $item['spesifikasi'] }}</div>
                                @endif
                            </td>
                            <td class="text-center">{{ $item['kategori'] }}</td>
                            <td class="text-center font-bold">{{ $item['jumlah'] }}</td>
                            <td class="text-center">{{ $item['satuan'] }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>

            {{-- ================= TABEL 4: PINJAM PAKAI ================= --}}
            @elseif($doc['tipe'] === 'peminjaman')
                <table class="data-table">
                    <thead>
                        <tr>
                            <th style="width: 5%;">No.</th>
                            <th style="width: 18%;">Kode Aset</th>
                            <th style="width: 32%;">Nama Barang &amp; Spesifikasi</th>
                            <th style="width: 8%;">Jumlah</th>
                            <th style="width: 10%;">Kondisi</th>
                            <th style="width: 13%;">Batas Kembali</th>
                            <th style="width: 14%;">Keperluan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($doc['items'] as $item)
                        <tr>
                            <td class="text-center">{{ $item['no'] }}</td>
                            <td style="font-family: monospace; font-size: 11px;">{{ $item['kode'] }}</td>
                            <td>
                                <strong>{{ $item['nama'] }}</strong>
                                @if(!empty($item['spesifikasi']) && $item['spesifikasi'] !== '-')
                                    <div class="sub-spec">{{ $item['spesifikasi'] }}</div>
                                @endif
                            </td>
                            <td class="text-center font-bold">{{ $item['jumlah'] }} Unit</td>
                            <td class="text-center">{{ $item['kondisi_awal'] }}</td>
                            <td class="text-center font-bold" style="color: #b91c1c;">{{ $item['batas_kembali'] }}</td>
                            <td>{{ $item['keperluan'] }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>

            {{-- ================= TABEL 5: PENGHAPUSAN ================= --}}
            @else
                <table class="data-table">
                    <thead>
                        <tr>
                            <th style="width: 5%;">No.</th>
                            <th style="width: 18%;">Kode Aset</th>
                            <th style="width: 30%;">Nama Barang &amp; Spesifikasi</th>
                            <th style="width: 9%;">Tahun</th>
                            <th style="width: 14%;">Kondisi Fisik</th>
                            <th style="width: 11%;">Nilai Buku</th>
                            <th style="width: 13%;">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($doc['items'] as $item)
                        <tr>
                            <td class="text-center">{{ $item['no'] }}</td>
                            <td style="font-family: monospace; font-size: 11px;">{{ $item['kode'] }}</td>
                            <td>
                                <strong>{{ $item['nama'] }}</strong>
                                @if(!empty($item['spesifikasi']) && $item['spesifikasi'] !== '-')
                                    <div class="sub-spec">{{ $item['spesifikasi'] }}</div>
                                @endif
                            </td>
                            <td class="text-center">{{ $item['tahun_pengadaan'] }}</td>
                            <td class="text-center font-bold" style="color: #b91c1c;">{{ $item['kondisi'] }}</td>
                            <td class="text-center">{{ $item['nilai_perolehan'] }}</td>
                            <td>{{ $item['alasan'] }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            @if(!empty($doc['alasan']) && $doc['tipe'] === 'mutasi')
                <p class="no-indent" style="font-size: 11.5px; margin: 4px 0 8px 0; text-indent: 0 !important;">
                    <strong>Alasan Mutasi:</strong> {{ $doc['alasan'] }}
                </p>
            @endif

            <p>
                {{ $doc['pernyataan'] }}
            </p>
        </div>

        <!-- ================= AREA TANDA TANGAN (TTD MENYESUAIKAN TIPE) ================= -->
        <div class="signatures">
            {{-- TIPE 1: DISTRIBUSI ASET --}}
            @if($doc['tipe'] === 'distribusi')
                <table>
                    <tr>
                        <td>
                            <p class="no-indent">Yang Menyerahkan :</p>
                            <p class="no-indent font-bold">PIHAK PERTAMA</p>
                            <div class="bast-qr-box">
                                {!! \App\Services\QrCodeService::generateWakaQrHtml('bast-distribusi', $doc['kode_transaksi'] ?? $doc['nomor']) !!}
                            </div>
                            <p class="no-indent sign-name"><u>{{ $doc['pihak_penyerah']['nama'] }}</u></p>
                            <p class="no-indent sig-nip">NIP. {{ $doc['pihak_penyerah']['nip'] }}</p>
                        </td>
                        <td>
                            <p class="no-indent">Yang Menerima :</p>
                            <p class="no-indent font-bold">PIHAK KEDUA</p>
                            <div class="bast-qr-box">
                                @if(!empty($doc['pihak_penerima']['ttd_penerima_uri']))
                                    @if(str_starts_with(trim($doc['pihak_penerima']['ttd_penerima_uri']), '<svg') || str_starts_with(trim($doc['pihak_penerima']['ttd_penerima_uri']), '<?xml'))
                                        {!! $doc['pihak_penerima']['ttd_penerima_uri'] !!}
                                    @else
                                        <img src="{{ $doc['pihak_penerima']['ttd_penerima_uri'] }}" class="bast-qr-img" alt="QR TTD Penerima" style="width: 44px; height: 44px; display: inline-block; vertical-align: middle;" />
                                    @endif
                                @else
                                    <div style="height: 48px;"></div>
                                @endif
                            </div>
                            <p class="no-indent sign-name"><u>({{ $doc['pihak_penerima']['nama'] }})</u></p>
                            <p class="no-indent sig-nip">{{ $doc['pihak_penerima']['jabatan'] ?? 'Penanggung Jawab Ruangan' }}</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding-top: 18px;">
                            <p class="no-indent font-bold">SAKSI I</p>
                            <div style="height: 42px;"></div>
                            <p class="no-indent">(...................................)</p>
                        </td>
                        <td style="padding-top: 18px;">
                            <p class="no-indent font-bold">SAKSI II</p>
                            <div style="height: 42px;"></div>
                            <p class="no-indent">(...................................)</p>
                        </td>
                    </tr>
                </table>

            {{-- TIPE 2: MUTASI ASET --}}
            @elseif($doc['tipe'] === 'mutasi')
                <table>
                    <tr>
                        <td style="width: 50%; padding: 0 10px;">
                            <p class="no-indent">Yang Menyerahkan :</p>
                            <p class="no-indent font-bold">PENANGGUNG JAWAB SEBELUMNYA</p>
                            <div class="bast-qr-box">
                                @if(!empty($doc['pihak_penyerah']['ttd_penerima_uri']))
                                    @if(str_starts_with(trim($doc['pihak_penyerah']['ttd_penerima_uri']), '<svg') || str_starts_with(trim($doc['pihak_penyerah']['ttd_penerima_uri']), '<?xml'))
                                        {!! $doc['pihak_penyerah']['ttd_penerima_uri'] !!}
                                    @else
                                        <img src="{{ $doc['pihak_penyerah']['ttd_penerima_uri'] }}" class="bast-qr-img" alt="QR TTD" style="width: 44px; height: 44px; display: inline-block; vertical-align: middle;" />
                                    @endif
                                @else
                                    <div style="height: 44px;"></div>
                                @endif
                            </div>
                            <p class="no-indent sign-name"><u>{{ $doc['pihak_penyerah']['nama'] ?: '(...................................)' }}</u></p>
                            <p class="no-indent sig-nip">{{ $doc['pihak_penyerah']['sub_info'] ?? ('PJ Ruangan ' . ($doc['pihak_penyerah']['unit'] ?? 'Asal')) }}</p>
                        </td>
                        <td style="width: 50%; padding: 0 10px;">
                            <p class="no-indent">Yang Menerima :</p>
                            <p class="no-indent font-bold">PENANGGUNG JAWAB BARU</p>
                            <div class="bast-qr-box">
                                @if(!empty($doc['pihak_penerima']['ttd_penerima_uri']))
                                    @if(str_starts_with(trim($doc['pihak_penerima']['ttd_penerima_uri']), '<svg') || str_starts_with(trim($doc['pihak_penerima']['ttd_penerima_uri']), '<?xml'))
                                        {!! $doc['pihak_penerima']['ttd_penerima_uri'] !!}
                                    @else
                                        <img src="{{ $doc['pihak_penerima']['ttd_penerima_uri'] }}" class="bast-qr-img" alt="QR TTD" style="width: 44px; height: 44px; display: inline-block; vertical-align: middle;" />
                                    @endif
                                @else
                                    <div style="height: 44px;"></div>
                                @endif
                            </div>
                            <p class="no-indent sign-name"><u>{{ $doc['pihak_penerima']['nama'] ?: '(...................................)' }}</u></p>
                            <p class="no-indent sig-nip">{{ $doc['pihak_penerima']['sub_info'] ?? ('PJ Ruangan ' . ($doc['pihak_penerima']['unit'] ?? 'Baru')) }}</p>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2" style="padding-top: 18px; text-align: center;">
                            <p class="no-indent">Mengetahui &amp; Menyetujui :</p>
                            <p class="no-indent font-bold">WAKIL KEPALA SEKOLAH BIDANG SARPRAS</p>
                            <div class="bast-qr-box">
                                {!! \App\Services\QrCodeService::generateWakaQrHtml('bast-mutasi', $doc['kode_transaksi'] ?? $doc['nomor']) !!}
                            </div>
                            <p class="no-indent sign-name"><u>{{ $doc['mengetahui']['nama'] ?? 'Sendy Trias Nugraha, S.Kom' }}</u></p>
                            <p class="no-indent sig-nip">NIP. {{ $doc['mengetahui']['nip'] ?? '198301042015021001' }}</p>
                        </td>
                    </tr>
                </table>

            {{-- TIPE 3: PENGELUARAN BHP --}}
            @elseif($doc['tipe'] === 'pengeluaran_bhp')
                <table>
                    <tr>
                        <td>
                            <p class="no-indent">Yang Menyerahkan :</p>
                            <p class="no-indent font-bold">PIHAK PERTAMA</p>
                            <div class="bast-qr-box">
                                {!! \App\Services\QrCodeService::generateWakaQrHtml('bast-bhp', $doc['kode_transaksi'] ?? $doc['nomor']) !!}
                            </div>
                            <p class="no-indent sign-name"><u>{{ $doc['pihak_penyerah']['nama'] }}</u></p>
                            <p class="no-indent sig-nip">NIP. {{ $doc['pihak_penyerah']['nip'] }}</p>
                        </td>
                        <td>
                            <p class="no-indent">Yang Menerima :</p>
                            <p class="no-indent font-bold">PIHAK KEDUA</p>
                            <div class="bast-qr-box">
                                @if(!empty($doc['pihak_penerima']['ttd_penerima_uri']))
                                    @if(str_starts_with(trim($doc['pihak_penerima']['ttd_penerima_uri']), '<svg') || str_starts_with(trim($doc['pihak_penerima']['ttd_penerima_uri']), '<?xml'))
                                        {!! $doc['pihak_penerima']['ttd_penerima_uri'] !!}
                                    @else
                                        <img src="{{ $doc['pihak_penerima']['ttd_penerima_uri'] }}" class="bast-qr-img" alt="QR TTD Penerima" style="width: 44px; height: 44px; display: inline-block; vertical-align: middle;" />
                                    @endif
                                @else
                                    <div style="height: 48px;"></div>
                                @endif
                            </div>
                            <p class="no-indent sign-name"><u>({{ $doc['pihak_penerima']['nama'] }})</u></p>
                            <p class="no-indent sig-nip">{{ $doc['pihak_penerima']['jabatan'] ?? 'Penerima Barang' }}</p>
                        </td>
                    </tr>
                </table>

            {{-- TIPE 4: PINJAM PAKAI ASET --}}
            @elseif($doc['tipe'] === 'peminjaman')
                <table>
                    <tr>
                        <td>
                            <p class="no-indent">Yang Menyerahkan :</p>
                            <p class="no-indent font-bold">PENGELOLA SARPRAS</p>
                            <div class="bast-qr-box">
                                {!! \App\Services\QrCodeService::generateWakaQrHtml('bast-pinjam', $doc['nomor']) !!}
                            </div>
                            <p class="no-indent sign-name"><u>{{ $doc['pihak_penyerah']['nama'] }}</u></p>
                            <p class="no-indent sig-nip">NIP. {{ $doc['pihak_penyerah']['nip'] }}</p>
                        </td>
                        <td>
                            <p class="no-indent">Yang Menerima :</p>
                            <p class="no-indent font-bold">PIHAK PEMINJAM</p>
                            <div class="bast-qr-box">
                                <div style="height: 48px;"></div>
                            </div>
                            <p class="no-indent sign-name"><u>({{ $doc['pihak_penerima']['nama'] }})</u></p>
                            <p class="no-indent sig-nip">{{ (!empty($doc['pihak_penerima']['nip']) && $doc['pihak_penerima']['nip'] !== '-') ? $doc['pihak_penerima']['nip'] : $doc['pihak_penerima']['jabatan'] }}</p>
                        </td>
                    </tr>
                </table>

            {{-- TIPE 5: PENGHAPUSAN ASET --}}
            @else
                <table>
                    <tr>
                        <td>
                            <p class="no-indent">Tim Pemeriksa :</p>
                            <p class="no-indent font-bold">PENGURUS BARANG</p>
                            <div class="bast-qr-box">
                                <div style="height: 48px;"></div>
                            </div>
                            <p class="no-indent sign-name"><u>{{ $doc['pihak_penyerah']['nama'] }}</u></p>
                            <p class="no-indent sig-nip">{{ $doc['pihak_penyerah']['jabatan'] }}</p>
                        </td>
                        <td>
                            <p class="no-indent">Ketua Tim Pemeriksa :</p>
                            <p class="no-indent font-bold">WAKA SARANA &amp; PRASARANA</p>
                            <div class="bast-qr-box">
                                {!! \App\Services\QrCodeService::generateWakaQrHtml('bast-hapus', $doc['nomor']) !!}
                            </div>
                            <p class="no-indent sign-name"><u>{{ $doc['pihak_penerima']['nama'] }}</u></p>
                            <p class="no-indent sig-nip">NIP. {{ $doc['pihak_penerima']['nip'] }}</p>
                        </td>
                    </tr>
                    @if(!empty($doc['mengesahkan']))
                    <tr>
                        <td colspan="2" style="padding-top: 18px; text-align: center;">
                            <p class="no-indent">Menyetujui &amp; Mengesahkan :</p>
                            <p class="no-indent font-bold">KEPALA SMK NEGERI 1 GORONTALO</p>
                            <div class="bast-qr-box">
                                <div style="height: 48px;"></div>
                            </div>
                            <p class="no-indent sign-name"><u>{{ $doc['mengesahkan']['nama'] }}</u></p>
                            <p class="no-indent sig-nip">SMK Negeri 1 Gorontalo</p>
                        </td>
                    </tr>
                    @endif
                </table>
            @endif
        </div>
    </div>

    <script>
        function triggerPrint() {
            window.focus();
            setTimeout(function() {
                window.print();
            }, 100);
        }

        if (document.readyState === 'complete') {
            triggerPrint();
        } else {
            window.addEventListener('load', triggerPrint);
        }
    </script>
</body>
</html>
