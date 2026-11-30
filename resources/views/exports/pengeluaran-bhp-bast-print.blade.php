<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BAST Pengeluaran BHP - {{ $basePengeluaran->kode_pengeluaran ?? '-' }}</title>
    <style>
        /* Standar Ukuran Kertas Cetak A4 agar pas 1 halaman persis seperti Print Preview */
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
            font-size: 11.5px;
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
            font-family: Arial, sans-serif;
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
            padding: 8mm 15mm 8mm 15mm;
            box-shadow: 0 4px 16px rgba(0,0,0,0.08);
            border-radius: 4px;
        }

        .document-title {
            text-align: center;
            margin: 8px 0 8px;
        }

        .document-title h3 {
            margin: 0;
            font-size: 14.5px;
            font-weight: bold;
            text-decoration: underline;
            letter-spacing: 0.5px;
        }

        .document-title p {
            margin: 2px 0 0;
            font-size: 12.5px;
            font-weight: bold;
            letter-spacing: 0.5px;
        }

        .document-no {
            margin: 3px 0 0;
            font-size: 11px;
            color: #334155;
            font-family: monospace;
        }

        .content {
            margin-bottom: 10px;
            text-align: justify;
        }

        .content p {
            margin: 6px 0;
            text-indent: 35px;
            font-size: 11.5px;
            line-height: 1.15;
        }

        .party-info {
            margin: 8px 0;
        }

        .party-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 3px;
        }

        .party-table td {
            padding: 2px 0;
            vertical-align: top;
            font-size: 11.5px;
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
            margin: 8px 0;
        }

        table.data-table th,
        table.data-table td {
            border: 1px solid #000;
            padding: 5px 7px;
            font-size: 11.5px;
            vertical-align: middle;
        }

        table.data-table th {
            font-weight: bold;
            text-align: center;
            background-color: #f2f2f2;
        }

        .signatures {
            margin-top: 14px;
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
            font-size: 11.5px;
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
            @page {
                size: A4 portrait;
                margin: 8mm 15mm 8mm 15mm;
            }
            html, body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
                font-size: 11.5px !important;
                line-height: 1.15 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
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
                Print Preview: BAST Pengeluaran BHP ({{ $basePengeluaran->kode_pengeluaran }})
            </span>
        </div>
        <div style="display: flex; gap: 10px;">
            <button onclick="window.print()" class="toolbar-btn btn-primary">
                Cetak Dokumen
            </button>
        </div>
    </div>

    <!-- Lembar Kertas BAST Pengeluaran BHP -->
    <div class="paper-sheet">
        @include('partials.kop-surat')

        <div class="document-title">
            <h3>BERITA ACARA</h3>
            <p>SERAH TERIMA BARANG HABIS PAKAI</p>
            <div class="document-no">Nomor: BAST-BHP/{{ \Carbon\Carbon::parse($basePengeluaran->tanggal_keluar)->format('Y') }}/{{ $basePengeluaran->kode_pengeluaran }}</div>
        </div>

        <div class="content">
            <p>
                Kami yang bertanda tangan dibawah ini, pada hari ini
                <strong>{{ \Carbon\Carbon::parse($basePengeluaran->tanggal_keluar)->translatedFormat('l') }}</strong>
                Tanggal
                <strong>{{ \Carbon\Carbon::parse($basePengeluaran->tanggal_keluar)->translatedFormat('d') }}</strong>
                Bulan
                <strong>{{ \Carbon\Carbon::parse($basePengeluaran->tanggal_keluar)->translatedFormat('F') }}</strong>
                Tahun
                <strong>{{ \Carbon\Carbon::parse($basePengeluaran->tanggal_keluar)->translatedFormat('Y') }}</strong> :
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

                <table class="party-table" style="margin-top: 6px;">
                    <tr>
                        <td class="party-label">Nama Penerima</td>
                        <td class="party-separator">:</td>
                        <td><strong>{{ $basePengeluaran->penerima }}</strong></td>
                    </tr>
                    <tr>
                        <td class="party-label">Jabatan / Status</td>
                        <td class="party-separator">:</td>
                        <td>{{ $basePengeluaran->jabatan_penerima ?: 'Guru / Pegawai Sekolah' }}</td>
                    </tr>
                    <tr>
                        <td class="party-label">Keperluan / Keterangan</td>
                        <td class="party-separator">:</td>
                        <td>{{ $basePengeluaran->keterangan ?: 'Keperluan Operasional Pembelajaran / Sekolah' }}</td>
                    </tr>
                    <tr>
                        <td colspan="3">Selanjutnya disebut <strong>PIHAK KEDUA</strong></td>
                    </tr>
                </table>
            </div>

            <p class="no-indent" style="text-indent: 35px !important;">
                PIHAK PERTAMA menyerahkan barang persediaan habis pakai kepada PIHAK KEDUA, dan PIHAK KEDUA menyatakan telah menerima barang tersebut dari PIHAK PERTAMA dalam keadaan baik dan lengkap berupa daftar rincian terlampir :
            </p>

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
                    @foreach($pengeluaranList as $index => $item)
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td>
                                <strong>{{ $item->aset?->nama_aset ?? '(Barang Dihapus)' }}</strong>
                            </td>
                            <td class="text-center">{{ $item->aset?->kategori ?? 'Habis Pakai' }}</td>
                            <td class="text-center" style="font-weight: bold;">{{ $item->jumlah }}</td>
                            <td class="text-center">{{ $item->satuan ?: ($item->aset?->satuan ?? 'Pcs') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <p>
                Demikianlah Berita Acara Serah Terima Barang Habis Pakai ini diperbuat oleh kedua belah pihak dengan sebenarnya. Barang persediaan tersebut telah diserahkan dan diterima dalam keadaan baik serta menjadi tanggung jawab PIHAK KEDUA untuk dipergunakan sebagaimana mestinya.
            </p>
        </div>

        <div class="signatures">
            <table>
                <tr>
                    <td>
                        <p class="no-indent">Yang Menyerahkan :</p>
                        <p class="no-indent">PIHAK PERTAMA</p>
                        <div class="bast-qr-box" style="justify-content: center;">
                            {!! \App\Services\QrCodeService::generateWakaQrHtml('bast-bhp', $basePengeluaran->kode_pengeluaran) !!}
                        </div>
                        <p class="no-indent sign-name"><u>Sendy Trias Nugraha, S.Kom</u></p>
                        <p class="no-indent" style="font-size: 10.5px;">NIP. 198301042015021001</p>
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
                        <p class="no-indent sign-name"><u>({{ $basePengeluaran->penerima }})</u></p>
                        <p class="no-indent" style="font-size: 10.5px;">{{ $basePengeluaran->jabatan_penerima ?: 'Penerima Barang' }}</p>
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

        // Jalankan auto-print jika dibuka langsung di window/tab utama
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

