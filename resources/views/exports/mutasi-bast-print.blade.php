<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Berita Acara Mutasi - {{ $baseMutasi->kode_mutasi ?? '-' }}</title>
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

        .toolbar-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border-radius: 8px;
            font-size: 13px;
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

        .no-indent {
            text-indent: 0 !important;
            margin: 0 !important;
        }

        .in-iframe .no-print-toolbar {
            display: none !important;
        }
        .in-iframe body {
            background: #ffffff !important;
        }
        .in-iframe .paper-sheet {
            margin: 0 !important;
            padding: 0 !important;
            box-shadow: none !important;
            border-radius: 0 !important;
            max-width: 100% !important;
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
        <div style="display: flex; align-items: center; gap: 12px;">
            <button onclick="window.close()" class="toolbar-btn btn-secondary">
                &larr; Tutup Tab
            </button>
            <span style="font-size: 13px; font-weight: 700; color: #1e293b;">
                Print Preview: Berita Acara Mutasi Aset ({{ $baseMutasi->kode_mutasi }})
            </span>
        </div>
        <div style="display: flex; gap: 10px;">
            <a href="{{ route('mutasi.export-bast', $baseMutasi->id) }}" class="toolbar-btn btn-secondary">
                Unduh PDF
            </a>
            <button onclick="window.print()" class="toolbar-btn btn-primary">
                Cetak Dokumen
            </button>
        </div>
    </div>

    @php
        $tglMutasi = $baseMutasi->tanggal_mutasi ? \Carbon\Carbon::parse($baseMutasi->tanggal_mutasi) : \Carbon\Carbon::now();
        $tahun = $tglMutasi->format('Y');
        $nomorBa = 'BA-MUT/' . $tahun . '/' . $baseMutasi->kode_mutasi;
    @endphp

    <!-- Lembar Kertas Berita Acara Mutasi -->
    <div class="paper-sheet">
        @include('partials.kop-surat')

        <div class="document-title">
            <h3>BERITA ACARA MUTASI INVENTARIS RUANGAN</h3>
            <p>NOMOR: {{ $nomorBa }}</p>
        </div>

        <div class="content">
            <p>
                Pada hari ini
                <strong>{{ $tglMutasi->locale('id')->translatedFormat('l') }}</strong>,
                tanggal
                <strong>{{ $tglMutasi->locale('id')->translatedFormat('d') }}</strong>
                bulan
                <strong>{{ $tglMutasi->locale('id')->translatedFormat('F') }}</strong>
                tahun
                <strong>{{ $tglMutasi->locale('id')->translatedFormat('Y') }}</strong>,
                bertempat di SMK Negeri 1 Gorontalo, kami yang bertanda tangan di bawah ini:
            </p>

            <div class="party-info">
                <!-- Pihak Pertama (PJ Sebelumnya / Yang Menyerahkan) -->
                <table class="party-table">
                    <tr>
                        <td class="party-label">Nama</td>
                        <td class="party-separator">:</td>
                        <td><strong>{{ $baseMutasi->penanggung_jawab_sebelumnya ?: '-' }}</strong></td>
                    </tr>
                    <tr>
                        <td class="party-label">Jabatan</td>
                        <td class="party-separator">:</td>
                        <td>Penanggung Jawab Ruangan Asal</td>
                    </tr>
                    <tr>
                        <td class="party-label">Ruangan Asal</td>
                        <td class="party-separator">:</td>
                        <td>{{ $baseMutasi->dariRuangan->nama_ruangan ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="party-label">Unit Kerja</td>
                        <td class="party-separator">:</td>
                        <td>SMK Negeri 1 Gorontalo</td>
                    </tr>
                    <tr>
                        <td colspan="3" style="padding-top: 3px;">Selanjutnya disebut sebagai <strong>PIHAK PERTAMA (Yang Menyerahkan)</strong></td>
                    </tr>
                </table>

                <!-- Pihak Kedua (PJ Baru / Yang Menerima) -->
                <table class="party-table" style="margin-top: 8px;">
                    <tr>
                        <td class="party-label">Nama</td>
                        <td class="party-separator">:</td>
                        <td><strong>{{ $baseMutasi->penanggung_jawab_baru ?: '-' }}</strong></td>
                    </tr>
                    <tr>
                        <td class="party-label">Jabatan</td>
                        <td class="party-separator">:</td>
                        <td>Penanggung Jawab Ruangan Baru</td>
                    </tr>
                    <tr>
                        <td class="party-label">Ruangan Tujuan</td>
                        <td class="party-separator">:</td>
                        <td>{{ $baseMutasi->keRuangan->nama_ruangan ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="party-label">Unit Kerja</td>
                        <td class="party-separator">:</td>
                        <td>SMK Negeri 1 Gorontalo</td>
                    </tr>
                    <tr>
                        <td colspan="3" style="padding-top: 3px;">Selanjutnya disebut sebagai <strong>PIHAK KEDUA (Yang Menerima)</strong></td>
                    </tr>
                </table>
            </div>

            <p class="no-indent" style="text-indent: 40px !important;">
                PIHAK PERTAMA telah menyerahkan barang inventaris sekolah kepada PIHAK KEDUA, dan PIHAK KEDUA menyatakan telah menerima barang inventaris tersebut dari PIHAK PERTAMA dalam keadaan baik dan lengkap untuk ditempatkan pada ruangan baru, dengan rincian sebagai berikut:
            </p>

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
                    @foreach($mutasiList as $index => $item)
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td style="font-family: monospace; font-size: 11px;">{{ $item->aset?->kode_aset ?? $item->aset?->kode_barang ?? '-' }}</td>
                            <td>
                                <strong>{{ $item->aset?->nama_aset ?? '(Aset Dihapus)' }}</strong>
                                @if($item->aset?->merek_tipe && $item->aset?->merek_tipe !== '-')
                                    <div style="font-size: 11px; color: #475569;">{{ $item->aset->merek_tipe }}</div>
                                @endif
                            </td>
                            <td>{{ $item->dariRuangan?->nama_ruangan ?? '-' }}</td>
                            <td>{{ $item->keRuangan?->nama_ruangan ?? '-' }}</td>
                            <td class="text-center font-bold">{{ $item->jumlah ?? 1 }} Unit</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if($baseMutasi->alasan)
                <p class="no-indent" style="font-size: 11.5px; margin: 4px 0 8px 0; text-indent: 0 !important;">
                    <strong>Alasan Mutasi:</strong> {{ $baseMutasi->alasan }}
                </p>
            @endif

            <p>
                Demikianlah Berita Acara Mutasi Inventaris Ruangan ini dibuat dengan sebenarnya oleh kedua belah pihak. Sejak ditandatanganinya berita acara ini, fisik barang resmi berpindah dan tanggung jawab pemeliharaan berada pada PIHAK KEDUA, serta pencatatan pada Kartu Inventaris Ruangan (KIR) kedua ruangan resmi diperbarui.
            </p>
        </div>

        <!-- AREA TANDA TANGAN (SESUAI REQUEST USER) -->
        <!-- Penanggung Jawab Sebelumnya, Penanggung Jawab Baru, serta Mengetahui Waka Sarpras (Tanpa Saksi) -->
        <div class="signatures">
            <table style="width: 100%; border-collapse: collapse; text-align: center;">
                <!-- Baris 1: PJ Sebelumnya (Yang Menyerahkan) & PJ Baru (Yang Menerima) -->
                <tr>
                    <td style="width: 50%; vertical-align: top; padding: 0 10px;">
                        <p class="no-indent">Yang Menyerahkan :</p>
                        <p class="no-indent" style="font-weight: bold;">PENANGGUNG JAWAB SEBELUMNYA</p>
                        <div class="bast-qr-box">
                            @if(!empty($qrCodePjSebelumnya))
                                {!! $qrCodePjSebelumnya !!}
                            @else
                                <div style="height: 44px;"></div>
                            @endif
                        </div>
                        <p class="no-indent sign-name"><u>{{ $baseMutasi->penanggung_jawab_sebelumnya ?: '(...................................)' }}</u></p>
                        <p class="no-indent" style="font-size: 11px;">PJ Ruangan {{ $baseMutasi->dariRuangan->nama_ruangan ?? 'Asal' }}</p>
                    </td>

                    <td style="width: 50%; vertical-align: top; padding: 0 10px;">
                        <p class="no-indent">Yang Menerima :</p>
                        <p class="no-indent" style="font-weight: bold;">PENANGGUNG JAWAB BARU</p>
                        <div class="bast-qr-box">
                            @if(!empty($qrCodePjBaru))
                                {!! $qrCodePjBaru !!}
                            @else
                                <div style="height: 44px;"></div>
                            @endif
                        </div>
                        <p class="no-indent sign-name"><u>{{ $baseMutasi->penanggung_jawab_baru ?: '(...................................)' }}</u></p>
                        <p class="no-indent" style="font-size: 11px;">PJ Ruangan {{ $baseMutasi->keRuangan->nama_ruangan ?? 'Baru' }}</p>
                    </td>
                </tr>

                <!-- Baris 2: Mengetahui Waka Sarpras (Di Tengah) -->
                <tr>
                    <td colspan="2" style="padding-top: 18px; text-align: center; vertical-align: top;">
                        <p class="no-indent">Mengetahui &amp; Menyetujui :</p>
                        <p class="no-indent" style="font-weight: bold;">WAKIL KEPALA SEKOLAH BIDANG SARPRAS</p>
                        <div class="bast-qr-box">
                            @if(!empty($qrCodeWaka))
                                {!! $qrCodeWaka !!}
                            @else
                                <div style="height: 48px;"></div>
                            @endif
                        </div>
                        <p class="no-indent sign-name"><u>Sendy Trias Nugraha, S.Kom</u></p>
                        <p class="no-indent" style="font-size: 11px;">NIP. 198301042015021001</p>
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <script>
        if (window.self !== window.top) {
            document.documentElement.classList.add('in-iframe');
        }

        function triggerPrint() {
            window.focus();
            setTimeout(function() {
                window.print();
            }, 100);
        }

        if (window.self === window.top) {
            if (document.readyState === 'complete') {
                triggerPrint();
            } else {
                window.addEventListener('load', triggerPrint);
            }
        }
    </script>
</body>
</html>

