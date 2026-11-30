<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak BAST Distribusi - {{ $distribusiList->first()->kode_distribusi ?? '-' }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800" rel="stylesheet" />
    <style>
        /* Standar Ukuran Kertas Cetak A4 / Folio agar pas 1 halaman */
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
            width: 130px;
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
            margin: 0 auto;
        }

        .bast-qr-box svg {
            width: 42px !important;
            height: 42px !important;
            max-width: 42px !important;
            max-height: 42px !important;
            display: block !important;
            margin: 0 auto !important;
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
                Print Preview: BAST Distribusi ({{ $distribusiList->first()->kode_distribusi }})
            </span>
        </div>
        <div style="display: flex; gap: 10px;">
            <button onclick="window.print()" class="toolbar-btn btn-primary">
                Cetak Dokumen
            </button>
        </div>
    </div>

    <!-- Lembar Kertas BAST -->
    <div class="paper-sheet">
        @include('partials.kop-surat')

        <div class="document-title">
            <h3>BERITA ACARA</h3>
            <p>SERAH TERIMA BARANG</p>
        </div>

        <div class="content">
            <p>
                Kami yang bertanda tangan dibawah ini, pada hari ini
                <strong>{{ \Carbon\Carbon::parse($distribusiList->first()->tanggal_distribusi)->translatedFormat('l') }}</strong>
                Tanggal
                <strong>{{ \Carbon\Carbon::parse($distribusiList->first()->tanggal_distribusi)->translatedFormat('d') }}</strong>
                Bulan
                <strong>{{ \Carbon\Carbon::parse($distribusiList->first()->tanggal_distribusi)->translatedFormat('F') }}</strong>
                Tahun
                <strong>{{ \Carbon\Carbon::parse($distribusiList->first()->tanggal_distribusi)->translatedFormat('Y') }}</strong>
            </p>

            <div class="party-info">
                <table class="party-table">
                    <tr>
                        <td class="party-label">Nama</td>
                        <td class="party-separator">:</td>
                        <td>Sendy Trias Nugraha, S.Kom</td>
                    </tr>
                    <tr>
                        <td class="party-label">NIP</td>
                        <td class="party-separator">:</td>
                        <td>198301042015021001</td>
                    </tr>
                    <tr>
                        <td class="party-label">Jabatan</td>
                        <td class="party-separator">:</td>
                        <td>Wakil Kepala Sekolah Bidang Sarana dan Prasarana</td>
                    </tr>
                    <tr>
                        <td colspan="3">Selanjutnya disebut <strong>PIHAK PERTAMA</strong></td>
                    </tr>
                </table>

                <table class="party-table" style="margin-top: 8px;">
                    <tr>
                        <td class="party-label">Nama</td>
                        <td class="party-separator">:</td>
                        <td>{{ $distribusiList->first()->nama_pihak_kedua }}</td>
                    </tr>
                    <tr>
                        <td class="party-label">Jabatan</td>
                        <td class="party-separator">:</td>
                        <td>{{ $distribusiList->first()->jabatan_pihak_kedua }}</td>
                    </tr>
                    <tr>
                        <td class="party-label">Lokasi/Ruangan</td>
                        <td class="party-separator">:</td>
                        <td>{{ $distribusiList->first()->keRuangan->nama_ruangan ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td colspan="3">Selanjutnya disebut <strong>PIHAK KEDUA</strong></td>
                    </tr>
                </table>
            </div>

            <p class="no-indent" style="text-indent: 40px !important;">
                PIHAK PERTAMA menyerahkan barang kepada PIHAK KEDUA, dan PIHAK KEDUA menyatakan telah menerima barang dari PIHAK PERTAMA berupa daftar terlampir :
            </p>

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
                    @foreach($distribusiList as $index => $item)
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td>{{ $item->aset?->nama_aset ?? '(Aset Dihapus/Tidak Ditemukan)' }}</td>
                            <td>{{ $item->keRuangan?->nama_ruangan ?? '-' }}</td>
                            <td class="text-center">{{ $item->aset?->kondisi_barang ?? $item->aset?->kondisi ?? 'Baik' }}</td>
                            <td class="text-center">{{ $item->jumlah }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <p>
                Demikianlah berita acara serah terima barang ini di perbuat oleh kedua belah pihak, adapun barang-barang tersebut dalam keadaan baik dan cukup, sejak penandatanganan berita acara ini, maka barang tersebut, menjadi tanggung jawab PIHAK KEDUA, memelihara / merawat dengan baik serta dipergunakan untuk keperluan (tempat dimana barang itu dibutuhkan).
            </p>
        </div>

        <div class="signatures">
            <table>
                <tr>
                    <td>
                        <p class="no-indent">Yang Menyerahkan :</p>
                        <p class="no-indent">PIHAK PERTAMA</p>
                        <div class="bast-qr-box" style="justify-content: center;">
                            {!! \App\Services\QrCodeService::generateWakaQrHtml('bast-distribusi', $distribusiList->first()->kode_distribusi) !!}
                        </div>
                        <p class="no-indent sign-name"><u>Sendy Trias Nugraha, S.Kom</u></p>
                        <p class="no-indent" style="font-size: 11px;">NIP. 198301042015021001</p>
                    </td>
                    <td>
                        <p class="no-indent">Yang Menerima :</p>
                        <p class="no-indent">PIHAK KEDUA</p>
                        @if(!empty($qrCodeSvg))
                            <div class="bast-qr-box">
                                {!! $qrCodeSvg !!}
                            </div>
                        @else
                            <div style="height: 48px;"></div>
                        @endif
                        <p class="no-indent sign-name"><u>({{ $distribusiList->first()->nama_pihak_kedua }})</u></p>
                        <p class="no-indent" style="font-size: 11px;">{{ $distribusiList->first()->jabatan_pihak_kedua ?: 'Penanggung Jawab Ruangan' }}</p>
                    </td>
                </tr>
                <tr>
                    <td style="padding-top: 18px;">
                        <p class="no-indent">SAKSI I</p>
                        <div style="height: 42px;"></div>
                        <p class="no-indent">(...................................)</p>
                    </td>
                    <td style="padding-top: 18px;">
                        <p class="no-indent">SAKSI II</p>
                        <div style="height: 42px;"></div>
                        <p class="no-indent">(...................................)</p>
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <script>
        if (window.self !== window.top) {
            document.documentElement.classList.add('in-iframe');
        }

        // Otomatis langsung buka dialog Print Preview bawaan browser saat halaman dimuat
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
