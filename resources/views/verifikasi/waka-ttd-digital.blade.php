<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Tanda Tangan Digital Waka Sarpras - {{ $docTitle }}</title>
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

        /* 2 Kolom Sejajar agar tidak memanjang ke bawah */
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
            font-size: 17px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.25;
        }

        .signer-role {
            font-size: 12.5px;
            color: #475569;
            font-weight: 600;
            margin-top: 3px;
        }

        .signer-nip {
            font-size: 11px;
            color: #64748b;
            font-family: monospace;
            margin-top: 2px;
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
            font-size: 12px;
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
            min-width: 110px;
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
                <!-- Kolom 1: Box Penandatangan Resmi -->
                <div class="signer-box">
                    <div>
                        <div class="signer-label">Pejabat Penandatangan Dokumen</div>
                        <div class="signer-name">{{ $wakaName }}</div>
                        <div class="signer-role">{{ $wakaJabatan }}</div>
                        <div class="signer-nip">NIP. {{ $wakaNip }}</div>
                    </div>

                    <!-- Tanda Tangan Gambar Resmi Waka Sarpras -->
                    <div class="signature-preview">
                        <img src="{{ $wakaTtdImage }}" alt="Tanda Tangan Digital {{ $wakaName }}">
                    </div>

                    <div>
                        <div class="signature-status-text">
                            <svg style="width: 15px; height: 15px; fill: currentColor;" viewBox="0 0 24 24">
                                <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/>
                            </svg>
                            Telah Ditandatangani Secara Sah
                        </div>
                        <div class="signature-status-sub">
                            Dokumen Resmi Sarana & Prasarana
                        </div>
                    </div>
                </div>

                <!-- Kolom 2: Informasi Dokumen yang Disahkan -->
                <div class="doc-section-wrapper">
                    <div class="doc-section-title">
                        <svg style="width: 15px; height: 15px; fill: #475569;" viewBox="0 0 24 24">
                            <path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/>
                        </svg>
                        Informasi Dokumen Resmi
                    </div>

                    <div class="doc-info-list">
                        <div class="doc-info-row">
                            <span class="info-label">Jenis Dokumen</span>
                            <span class="info-val">{{ $docTitle }}</span>
                        </div>
                        @if($docNumber && $docNumber !== '-')
                        <div class="doc-info-row">
                            <span class="info-label">Nomor / Kode</span>
                            <span class="info-val">{{ $docNumber }}</span>
                        </div>
                        @endif
                        <div class="doc-info-row">
                            <span class="info-label">Tanggal Sah</span>
                            <span class="info-val">{{ $docDate }}</span>
                        </div>
                        @foreach($docSummary as $lbl => $val)
                            @if(!in_array($lbl, ['Nomor BAST', 'Jenis Laporan']))
                            <div class="doc-info-row">
                                <span class="info-label">{{ $lbl }}</span>
                                <span class="info-val">{{ $val }}</span>
                            </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Daftar Rincian Barang jika ada -->
            @if(count($itemsList) > 0)
            <div class="items-section">
                <div class="doc-section-title">
                    <svg style="width: 15px; height: 15px; fill: #475569;" viewBox="0 0 24 24">
                        <path d="M20 2H4c-1 0-2 .9-2 2v3.01c0 .72.43 1.34 1 1.69V20c0 1.1 1.1 2 2 2h14c.9 0 2-.9 2-2V8.7c.57-.35 1-.97 1-1.69V4c0-1.1-1-2-2-2zm-1 18H5V9h14v11zm1-13H4V4h16v3z"/>
                    </svg>
                    Daftar Rincian Barang dalam Dokumen ({{ count($itemsList) }} Item)
                </div>

                <div class="items-table-wrapper">
                    <table class="items-table">
                        <thead>
                            <tr>
                                <th style="width: 8%; text-align: center;">No</th>
                                <th style="width: 25%;">Kode</th>
                                <th style="width: 37%;">Nama Barang</th>
                                <th style="width: 15%; text-align: center;">Kondisi / Kategori</th>
                                <th style="width: 15%; text-align: right;">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($itemsList as $it)
                                <tr>
                                    <td style="text-align: center; font-weight: 600; color: #64748b;">{{ $it['no'] }}</td>
                                    <td style="font-family: monospace; font-size: 11.5px; color: #475569; font-weight: 600;">
                                        {{ $it['kode'] }}
                                    </td>
                                    <td>
                                        <strong style="color: #0f172a;">{{ $it['nama'] }}</strong>
                                    </td>
                                    <td style="text-align: center;">
                                        <span style="font-size: 11.5px; padding: 2.5px 8px; border-radius: 4px; background: #ecfdf5; color: #047857; font-weight: 700;">
                                            {{ $it['kondisi'] }}
                                        </span>
                                    </td>
                                    <td style="text-align: right; font-weight: 800; color: #1e6b0e; font-size: 13px;">
                                        {{ $it['jumlah'] }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif
        </div>

        <!-- Footer -->
        <div class="card-footer">
            Keaslian tanda tangan elektronik ini dijamin dan tersimpan secara resmi pada sistem database <strong>{{ $appName }}</strong>.
        </div>
    </div>
</body>
</html>

