<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Tanda Tangan Digital BAST Distribusi - {{ $baseDistribusi->kode_distribusi ?? 'SI MALEO' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: #f8fafc;
            color: #0f172a;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
        }

        .verification-container {
            width: 100%;
            max-width: 780px;
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 10px 30px -5px rgba(0, 0, 0, 0.05), 0 4px 12px -2px rgba(0, 0, 0, 0.02);
            border: 1px solid #e2e8f0;
            overflow: hidden;
            transition: all 0.2s ease;
        }

        .card-header {
            background: #ffffff;
            padding: 24px 28px 18px;
            text-align: center;
            border-bottom: 1px solid #f1f5f9;
        }

        .logo-wrapper {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 10px;
        }

        .logo-img {
            height: 64px;
            width: auto;
            object-fit: contain;
            filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.06));
        }

        .system-title {
            font-size: 19px;
            font-weight: 800;
            color: #1e293b;
            letter-spacing: -0.3px;
        }

        .system-subtitle {
            font-size: 13px;
            color: #64748b;
            margin-top: 3px;
            font-weight: 500;
        }

        /* Teks Verifikasi Hijau Tua Tanpa Border */
        .verified-text {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            color: #1e6b0e;
            font-size: 13.5px;
            font-weight: 800;
            margin-top: 12px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .verified-text svg {
            width: 19px;
            height: 19px;
            fill: #1e6b0e;
            flex-shrink: 0;
        }

        .card-body {
            padding: 24px 28px;
        }

        /* 2 Kolom Sejajar agar tidak kepanjangan */
        .grid-two-cols {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            align-items: stretch;
            margin-bottom: 20px;
        }

        @media (max-width: 720px) {
            .grid-two-cols {
                grid-template-columns: 1fr;
                gap: 16px;
            }
            .verification-container {
                max-width: 100%;
            }
        }

        .signer-box {
            background: #ffffff;
            border: 1.5px solid #e2e8f0;
            border-radius: 16px;
            padding: 18px 18px 16px;
            text-align: center;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.02);
        }

        .signer-label {
            font-size: 11.5px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #64748b;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .signer-name {
            font-size: 18px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.25;
        }

        .signer-role {
            font-size: 13px;
            color: #475569;
            font-weight: 500;
            margin-top: 3px;
        }

        .signature-preview {
            margin: 12px auto 10px;
            height: 90px;
            width: 100%;
            max-width: 250px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #fafafa;
            border: 1px dashed #cbd5e1;
            border-radius: 12px;
            padding: 8px;
        }

        .signature-preview img {
            max-height: 100%;
            max-width: 100%;
            object-fit: contain;
            filter: contrast(110%);
        }

        .signature-status-text {
            font-size: 12.5px;
            font-weight: 700;
            color: #1e6b0e;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }

        .signature-status-sub {
            font-size: 11.5px;
            color: #64748b;
            margin-top: 2px;
        }

        /* Dokumen detail ringkas */
        .doc-section-wrapper {
            display: flex;
            flex-direction: column;
        }

        .doc-section-title {
            font-size: 12px;
            font-weight: 700;
            color: #334155;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .doc-info-list {
            background: #f8fafc;
            border-radius: 16px;
            padding: 14px 16px;
            border: 1px solid #f1f5f9;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-around;
        }

        .doc-info-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding: 6px 0;
            font-size: 12.5px;
            border-bottom: 1px solid #edf2f7;
        }

        .doc-info-row:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }
        .doc-info-row:first-child {
            padding-top: 0;
        }

        .info-label {
            color: #64748b;
            font-weight: 500;
            min-width: 105px;
        }

        .info-val {
            color: #0f172a;
            font-weight: 600;
            text-align: right;
            word-break: break-word;
        }

        /* Tabel item barang tegas dan berbatas jelas */
        .items-section {
            margin-top: 4px;
        }

        .items-table-wrapper {
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            overflow: hidden;
            margin-top: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
            background: #ffffff;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12.5px;
            margin: 0;
        }

        .items-table th {
            background-color: #f1f5f9;
            color: #334155;
            font-weight: 700;
            text-align: left;
            padding: 10px 14px;
            border-bottom: 2px solid #cbd5e1;
            border-right: 1px solid #e2e8f0;
            font-size: 11.5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .items-table th:last-child {
            border-right: none;
        }

        .items-table td {
            padding: 10px 14px;
            border-bottom: 1px solid #e2e8f0;
            border-right: 1px solid #e2e8f0;
            color: #1e293b;
            background-color: #ffffff;
            vertical-align: middle;
        }

        .items-table td:last-child {
            border-right: none;
        }

        .items-table tbody tr:nth-child(even) td {
            background-color: #f8fafc;
        }

        .items-table tbody tr:hover td {
            background-color: #f1f5f9;
        }

        .items-table tbody tr:last-child td {
            border-bottom: none;
        }

        .card-footer {
            background: #fafafa;
            border-top: 1px solid #f1f5f9;
            padding: 14px 24px;
            text-align: center;
            font-size: 12px;
            color: #64748b;
            line-height: 1.4;
        }
    </style>
</head>
<body>
    @php
        $appLogo = asset('logo aplikasi/maleo_logo_icon.png');
        $appName = ($appSetting && $appSetting->nama_sistem) ? $appSetting->nama_sistem : 'SI MALEO';
        $appDesc = ($appSetting && $appSetting->deskripsi) ? $appSetting->deskripsi : 'SMK Negeri 1 Gorontalo';
        $tanggalFormat = $baseDistribusi->tanggal_distribusi 
            ? \Carbon\Carbon::parse($baseDistribusi->tanggal_distribusi)->translatedFormat('l, d F Y') 
            : '-';
        $tahun = $baseDistribusi->tanggal_distribusi ? date('Y', strtotime($baseDistribusi->tanggal_distribusi)) : date('Y');
        $nomorBast = "BAST-DISTRIBUSI/{$tahun}/" . ($baseDistribusi->kode_distribusi ?? $baseDistribusi->id);
    @endphp

    <div class="verification-container">
        <!-- Header -->
        <div class="card-header">
            <div class="logo-wrapper">
                <img src="{{ $appLogo }}" alt="{{ $appName }}" class="logo-img">
            </div>
            <h1 class="system-title">{{ $appName }}</h1>
            <p class="system-subtitle">{{ $appDesc }}</p>

            <!-- Status Teks Hijau Tua Tanpa Border -->
            <div class="verified-text">
                <svg viewBox="0 0 24 24">
                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                </svg>
                TANDA TANGAN DIGITAL TERVERIFIKASI
            </div>
        </div>

        <!-- Body -->
        <div class="card-body">
            <!-- 2 Kolom Sejajar (Signer + Doc Info) -->
            <div class="grid-two-cols">
                <!-- Kolom 1: Box Penandatangan -->
                <div class="signer-box">
                    <div>
                        <div class="signer-label">Pihak yang Menandatangani (Penerima)</div>
                        <div class="signer-name">{{ $baseDistribusi->nama_pihak_kedua }}</div>
                        <div class="signer-role">{{ $baseDistribusi->jabatan_pihak_kedua ?: 'Penanggung Jawab Ruangan' }}</div>
                    </div>

                    <!-- Tanda Tangan Gambar / Paraf -->
                    <div class="signature-preview">
                        @if(!empty($baseDistribusi->ttd_pihak_kedua))
                            <img src="{{ $baseDistribusi->ttd_pihak_kedua }}" alt="Tanda Tangan Digital {{ $baseDistribusi->nama_pihak_kedua }}">
                        @else
                            <span style="font-size: 12.5px; color: #94a3b8; font-style: italic;">
                                (Tanda tangan belum dibubuhkan di sistem)
                            </span>
                        @endif
                    </div>

                    <div>
                        <div class="signature-status-text">
                            <svg style="width: 15px; height: 15px; fill: currentColor;" viewBox="0 0 24 24">
                                <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/>
                            </svg>
                            Telah Ditandatangani Secara Sah
                        </div>
                        <div class="signature-status-sub">
                            Pada: {{ $tanggalFormat }}
                        </div>
                    </div>
                </div>

                <!-- Kolom 2: Detail Dokumen Terkait -->
                <div class="doc-section-wrapper">
                    <div class="doc-section-title">
                        <svg style="width: 15px; height: 15px; fill: #475569;" viewBox="0 0 24 24">
                            <path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/>
                        </svg>
                        Informasi Dokumen Berita Acara
                    </div>

                    <div class="doc-info-list">
                        <div class="doc-info-row">
                            <span class="info-label">Nomor BAST</span>
                            <span class="info-val">{{ $nomorBast }}</span>
                        </div>
                        <div class="doc-info-row">
                            <span class="info-label">Kode Distribusi</span>
                            <span class="info-val">{{ $baseDistribusi->kode_distribusi ?? '-' }}</span>
                        </div>
                        <div class="doc-info-row">
                            <span class="info-label">Tanggal Penyerahan</span>
                            <span class="info-val">{{ $tanggalFormat }}</span>
                        </div>
                        <div class="doc-info-row">
                            <span class="info-label">Ruangan Tujuan</span>
                            <span class="info-val">{{ $baseDistribusi->keRuangan?->nama_ruangan ?? '-' }}</span>
                        </div>
                        <div class="doc-info-row">
                            <span class="info-label">Pihak Pertama</span>
                            <span class="info-val">Sendy Trias Nugraha, S.Kom (Waka Sarpras)</span>
                        </div>
                        <div class="doc-info-row">
                            <span class="info-label">Pihak Kedua</span>
                            <span class="info-val">{{ $baseDistribusi->nama_pihak_kedua }}</span>
                        </div>
                        @if($baseDistribusi->keterangan)
                        <div class="doc-info-row">
                            <span class="info-label">Catatan</span>
                            <span class="info-val">{{ $baseDistribusi->keterangan }}</span>
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Daftar Rincian Barang -->
            <div class="items-section">
                <div class="doc-section-title">
                    <svg style="width: 15px; height: 15px; fill: #475569;" viewBox="0 0 24 24">
                        <path d="M20 2H4c-1 0-2 .9-2 2v3.01c0 .72.43 1.34 1 1.69V20c0 1.1 1.1 2 2 2h14c.9 0 2-.9 2-2V8.7c.57-.35 1-.97 1-1.69V4c0-1.1-1-2-2-2zm-1 18H5V9h14v11zm1-13H4V4h16v3z"/>
                    </svg>
                    Aset yang Didistribusikan ({{ count($distribusiList) }} Macam Barang)
                </div>

                <div class="items-table-wrapper">
                    <table class="items-table">
                        <thead>
                            <tr>
                                <th style="width: 8%; text-align: center;">No</th>
                                <th style="width: 25%;">Kode Aset</th>
                                <th style="width: 37%;">Nama Barang</th>
                                <th style="width: 15%; text-align: center;">Kondisi</th>
                                <th style="width: 15%; text-align: right;">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($distribusiList as $idx => $item)
                                <tr>
                                    <td style="text-align: center; font-weight: 600; color: #64748b;">{{ $idx + 1 }}</td>
                                    <td style="font-family: monospace; font-size: 11.5px; color: #475569; font-weight: 600;">
                                        {{ $item->aset?->kode_aset ?? '-' }}
                                    </td>
                                    <td>
                                        <strong style="color: #0f172a;">{{ $item->aset?->nama_aset ?? '(Aset Dihapus)' }}</strong>
                                    </td>
                                    <td style="text-align: center;">
                                        <span style="font-size: 11.5px; padding: 2.5px 8px; border-radius: 4px; background: #ecfdf5; color: #047857; font-weight: 700;">
                                            {{ $item->aset?->kondisi_barang ?? $item->aset?->kondisi ?? 'Baik' }}
                                        </span>
                                    </td>
                                    <td style="text-align: right; font-weight: 800; color: #1e6b0e; font-size: 13px;">
                                        {{ $item->jumlah }} Unit
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="card-footer">
            Keaslian tanda tangan elektronik ini dijamin dan tersimpan secara resmi pada sistem database <strong>{{ $appName }}</strong>.
        </div>
    </div>
</body>
</html>

