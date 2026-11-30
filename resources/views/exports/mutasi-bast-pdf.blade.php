<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Berita Acara Mutasi Aset - {{ $baseMutasi->kode_mutasi }}</title>
    <style>
        @page {
            size: a4 portrait;
            margin: 1.2cm 1.5cm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 11.5px;
            color: #000;
            line-height: 1.15;
            margin: 0;
        }

        .document-title {
            text-align: center;
            margin: 10px 0 12px;
        }

        .document-title h3 {
            margin: 0;
            font-size: 14px;
            font-weight: bold;
            text-decoration: underline;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .document-title p {
            margin: 2px 0 0;
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 0.5px;
        }

        .content {
            margin-bottom: 12px;
            text-align: justify;
        }

        .content p {
            margin: 6px 0;
            text-indent: 35px;
            font-size: 11.5px;
            line-height: 1.2;
        }

        .party-info {
            margin: 8px 0;
        }

        .party-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4px;
        }

        .party-table td {
            padding: 2px 0;
            vertical-align: top;
            font-size: 11.5px;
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
            margin: 10px 0;
        }

        table.data-table th,
        table.data-table td {
            border: 1px solid #000;
            padding: 5px 6px;
            font-size: 11px;
            vertical-align: middle;
        }

        table.data-table th {
            font-weight: bold;
            text-align: center;
            background-color: #f2f2f2;
        }

        .signatures {
            margin-top: 15px;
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

    @php
        $tglMutasi = $baseMutasi->tanggal_mutasi ? \Carbon\Carbon::parse($baseMutasi->tanggal_mutasi) : \Carbon\Carbon::now();
        $tahun = $tglMutasi->format('Y');
        $nomorBa = 'BA-MUT/' . $tahun . '/' . $baseMutasi->kode_mutasi;
    @endphp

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
                    <td colspan="3" style="padding-top: 2px;">Selanjutnya disebut sebagai <strong>PIHAK PERTAMA (Yang Menyerahkan)</strong></td>
                </tr>
            </table>

            <!-- Pihak Kedua (PJ Baru / Yang Menerima) -->
            <table class="party-table" style="margin-top: 6px;">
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
                    <td colspan="3" style="padding-top: 2px;">Selanjutnya disebut sebagai <strong>PIHAK KEDUA (Yang Menerima)</strong></td>
                </tr>
            </table>
        </div>

        <p class="no-indent" style="text-indent: 35px !important;">
            PIHAK PERTAMA telah menyerahkan barang inventaris sekolah kepada PIHAK KEDUA, dan PIHAK KEDUA menyatakan telah menerima barang inventaris tersebut dari PIHAK PERTAMA dalam keadaan baik dan lengkap untuk ditempatkan pada ruangan baru, dengan rincian sebagai berikut:
        </p>

        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 5%;">No.</th>
                    <th style="width: 20%;">Kode Aset</th>
                    <th style="width: 33%;">Nama Barang &amp; Spesifikasi</th>
                    <th style="width: 17%;">Ruangan Asal</th>
                    <th style="width: 17%;">Ruangan Tujuan</th>
                    <th style="width: 8%;">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                @foreach($mutasiList as $index => $item)
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td style="font-family: monospace; font-size: 10px;">{{ $item->aset?->kode_aset ?? $item->aset?->kode_barang ?? '-' }}</td>
                        <td>
                            <strong>{{ $item->aset?->nama_aset ?? '(Aset Dihapus)' }}</strong>
                            @if($item->aset?->merek_tipe && $item->aset?->merek_tipe !== '-')
                                <div style="font-size: 10px; color: #475569;">{{ $item->aset->merek_tipe }}</div>
                            @endif
                        </td>
                        <td>{{ $item->dariRuangan?->nama_ruangan ?? '-' }}</td>
                        <td>{{ $item->keRuangan?->nama_ruangan ?? '-' }}</td>
                        <td class="text-center" style="font-weight: bold;">{{ $item->jumlah ?? 1 }} Unit</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if($baseMutasi->alasan)
            <p class="no-indent" style="font-size: 11px; margin: 3px 0 6px 0; text-indent: 0 !important;">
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
                    <div style="height: 48px; text-align: center; margin: 2px auto;">
                        @if(!empty($qrCodePjSebelumnya))
                            {!! $qrCodePjSebelumnya !!}
                        @else
                            <div style="height: 44px;"></div>
                        @endif
                    </div>
                    <p class="no-indent sign-name"><u>{{ $baseMutasi->penanggung_jawab_sebelumnya ?: '(...................................)' }}</u></p>
                    <p class="no-indent" style="font-size: 10.5px;">PJ Ruangan {{ $baseMutasi->dariRuangan->nama_ruangan ?? 'Asal' }}</p>
                </td>

                <td style="width: 50%; vertical-align: top; padding: 0 10px;">
                    <p class="no-indent">Yang Menerima :</p>
                    <p class="no-indent" style="font-weight: bold;">PENANGGUNG JAWAB BARU</p>
                    <div style="height: 48px; text-align: center; margin: 2px auto;">
                        @if(!empty($qrCodePjBaru))
                            {!! $qrCodePjBaru !!}
                        @else
                            <div style="height: 44px;"></div>
                        @endif
                    </div>
                    <p class="no-indent sign-name"><u>{{ $baseMutasi->penanggung_jawab_baru ?: '(...................................)' }}</u></p>
                    <p class="no-indent" style="font-size: 10.5px;">PJ Ruangan {{ $baseMutasi->keRuangan->nama_ruangan ?? 'Baru' }}</p>
                </td>
            </tr>

            <!-- Baris 2: Mengetahui Waka Sarpras (Di Tengah) -->
            <tr>
                <td colspan="2" style="padding-top: 15px; text-align: center; vertical-align: top;">
                    <p class="no-indent">Mengetahui &amp; Menyetujui :</p>
                    <p class="no-indent" style="font-weight: bold;">WAKIL KEPALA SEKOLAH BIDANG SARPRAS</p>
                    <div style="height: 48px; text-align: center; margin: 2px auto;">
                        @if(!empty($qrCodeWaka))
                            {!! $qrCodeWaka !!}
                        @else
                            <div style="height: 48px;"></div>
                        @endif
                    </div>
                    <p class="no-indent sign-name"><u>Sendy Trias Nugraha, S.Kom</u></p>
                    <p class="no-indent" style="font-size: 10.5px;">NIP. 198301042015021001</p>
                </td>
            </tr>
        </table>
    </div>

</body>
</html>

