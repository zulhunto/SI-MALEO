<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>BAST Distribusi Aset - {{ $distribusiList->first()->kode_distribusi }}</title>
    <style>
        /* ===== Ukuran Kertas F4 (215mm x 330mm / Folio) =====
           Catatan: jika PDF di-generate lewat barryvdh/laravel-dompdf,
           set juga di controller: $pdf->setPaper('folio', 'portrait');
           Baris @page di bawah ini akan tetap dipakai dompdf sebagai acuan margin. */
        @page {
            size: 215mm 330mm;
            margin: 2.5cm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 12px;
            color: #000;
            line-height: 1.15;
            margin: 0;
        }

        .header {
            text-align: center;
            border-bottom: 3px double #000;
            padding-bottom: 8px;
            margin-bottom: 22px;
        }

        .header h1 {
            margin: 0;
            font-size: 13px;
            font-weight: normal;
            letter-spacing: 0.3px;
        }

        .header h2 {
            margin: 2px 0 0;
            font-size: 14px;
            font-weight: bold;
        }

        .header h3 {
            margin: 3px 0 0;
            font-size: 18px;
            font-weight: bold;
            letter-spacing: 1px;
        }

        .document-title {
            text-align: center;
            margin-bottom: 8px;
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
            margin-bottom: 20px;
            text-align: justify;
        }

        .content p {
            margin: 12px 0;
            text-indent: 40px;
        }

        .content p:first-child {
            margin-top: 6px;
        }

        .party-info {
            margin: 18px 0;
        }

        .party-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }

        .party-table td {
            padding: 4px 0;
            vertical-align: top;
            font-size: 13px;
            line-height: 1.0;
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
            margin: 22px 0;
        }

        table.data-table th,
        table.data-table td {
            border: 1px solid #000;
            padding: 7px 9px;
            font-size: 13px;
            vertical-align: middle;
        }

        table.data-table th {
            font-weight: bold;
            text-align: center;
            background-color: #f2f2f2;
        }

        .signatures {
            margin-top: 45px;
            width: 100%;
        }

        .signatures table {
            width: 100%;
            text-align: center;
            border-collapse: collapse;
        }

        .signatures td {
            width: 50%;
            padding-bottom: 75px;
            vertical-align: top;
            font-size: 13px;
        }

        .signatures p {
            line-height: 1;
        }

        .sign-name {
            font-weight: bold;
        }

        .text-center {
            text-align: center;
        }

        .no-indent {
            text-indent: 0 !important;
            margin: 0 !important;
        }
    </style>
</head>

<body>

    @include('partials.kop-surat')

    <!-- Wrapper untuk mensejajarkan isi dokumen dengan garis kop surat -->
    <div>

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

                <table class="party-table" style="margin-top: 15px;">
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
                        <td>{{ $distribusiList->first()->keRuangan->nama_ruangan }}</td>
                    </tr>
                    <tr>
                        <td colspan="3">Selanjutnya disebut <strong>PIHAK KEDUA</strong></td>
                    </tr>
                </table>
            </div>

            <p class="no-indent" style="text-indent: 40px !important;">
                PIHAK PERTAMA menyerahkan barang kepada PIHAK KEDUA, dan PIHAK KEDUA menyatakan telah menerima barang
                dari
                PIHAK PERTAMA berupa daftar terlampir :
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
                            <td class="text-center">{{ $item->aset?->kondisi ?? '-' }}</td>
                            <td class="text-center">{{ $item->jumlah }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <p>
                Demikianlah berita acara serah terima barang ini di perbuat oleh kedua belah pihak, adapun barang-barang
                tersebut dalam keadaan baik dan cukup, sejak penandatanganan berita acara ini, maka barang tersebut,
                menjadi
                tanggung jawab PIHAK KEDUA, memelihara / merawat dengan baik serta dipergunakan untuk keperluan (tempat
                dimana barang itu dibutuhkan).
            </p>
        </div>

        <div class="signatures">
            <table>
                <tr>
                    <td>
                        <p class="no-indent">Yang Menyerahkan :</p>
                        <p class="no-indent">PIHAK PERTAMA</p>
                        <div style="height: 48px; text-align: center; margin: 3px auto;">
                            {!! \App\Services\QrCodeService::generateWakaQrHtml('bast-distribusi', $distribusiList->first()->kode_distribusi) !!}
                        </div>
                        <p class="no-indent sign-name"><u>Sendy Trias Nugraha, S.Kom</u></p>
                        <p class="no-indent" style="font-size: 11px;">NIP. 198301042015021001</p>
                    </td>
                    <td>
                        <p class="no-indent">Yang Menerima :</p>
                        <p class="no-indent">PIHAK KEDUA</p>
                        @if(!empty($qrCodeSvg))
                            <div style="height: 48px; text-align: center; margin: 3px auto;">
                                <img src="data:image/svg+xml;base64,{{ base64_encode($qrCodeSvg) }}" width="46" height="46" style="width: 46px; height: 46px; display: inline-block; vertical-align: middle;" alt="QR Pihak Kedua" />
                            </div>
                        @else
                            <div style="height: 48px;"></div>
                        @endif
                        <p class="no-indent sign-name"><u>({{ $distribusiList->first()->nama_pihak_kedua }})</u></p>
                        <p class="no-indent" style="font-size: 11px;">{{ $distribusiList->first()->jabatan_pihak_kedua ?: 'Penanggung Jawab Ruangan' }}</p>
                    </td>
                </tr>
                <tr>
                    <td style="padding-top: 30px;">
                        <p class="no-indent">SAKSI I</p>
                        <br><br><br><br>
                        <p class="no-indent">(...................................)</p>
                    </td>
                    <td style="padding-top: 30px;">
                        <p class="no-indent">SAKSI II</p>
                        <br><br><br><br>
                        <p class="no-indent">(...................................)</p>
                    </td>
                </tr>
            </table>
        </div>
    </div>
</body>

</html>
