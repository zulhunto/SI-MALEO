<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Data Ruangan</title>
    <style>
        @page {
            size: a4 landscape;
            margin: 1.5cm 1.2cm;
        }
        body { 
            font-family: Arial, Helvetica, sans-serif; 
            font-size: 11px; 
            color: #1e293b;
            line-height: 1.4;
        }
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 15px; 
        }
        th, td { 
            border: 1px solid #334155; 
            padding: 6px 8px; 
            vertical-align: middle; 
        }
        th { 
            background-color: #f1f5f9; 
            font-weight: bold;
            font-size: 10.5px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .header { 
            text-align: center; 
            margin-bottom: 20px; 
        }
        .ttd-table td { 
            border: none !important; 
            padding: 4px; 
        }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .font-mono { font-family: monospace, Courier, sans-serif; }
        
        .photo-thumb {
            width: 72px;
            height: 48px;
            object-fit: cover;
            border-radius: 4px;
            border: 1px solid #cbd5e1;
            display: block;
            margin: 0 auto;
        }
        .no-photo {
            color: #94a3b8;
            font-size: 9px;
            font-style: italic;
            display: block;
            text-align: center;
        }
    </style>
</head>
<body>
    @include('partials.kop-surat', ['landscape' => true])

    @php
        // Helper untuk me-resolve foto ke Base64 agar DomPDF dapat merender gambar secara stabil
        $getFotoBase64 = function($foto) {
            if (!$foto) return null;
            
            if (filter_var($foto, FILTER_VALIDATE_URL)) {
                return $foto;
            }

            $storagePath = storage_path('app/public/' . ltrim($foto, '/'));
            if (file_exists($storagePath)) {
                $ext = strtolower(pathinfo($storagePath, PATHINFO_EXTENSION)) ?: 'jpeg';
                if ($ext === 'jpg') $ext = 'jpeg';
                return 'data:image/' . $ext . ';base64,' . base64_encode(file_get_contents($storagePath));
            }

            $publicStoragePath = public_path('storage/' . ltrim($foto, '/'));
            if (file_exists($publicStoragePath)) {
                $ext = strtolower(pathinfo($publicStoragePath, PATHINFO_EXTENSION)) ?: 'jpeg';
                if ($ext === 'jpg') $ext = 'jpeg';
                return 'data:image/' . $ext . ';base64,' . base64_encode(file_get_contents($publicStoragePath));
            }

            $publicPath = public_path(ltrim($foto, '/'));
            if (file_exists($publicPath)) {
                $ext = strtolower(pathinfo($publicPath, PATHINFO_EXTENSION)) ?: 'jpeg';
                if ($ext === 'jpg') $ext = 'jpeg';
                return 'data:image/' . $ext . ';base64,' . base64_encode(file_get_contents($publicPath));
            }

            return null;
        };
    @endphp

    <div class="header">
        <h2 style="margin: 0; font-size: 14px; text-transform: uppercase;">Laporan Data Ruangan</h2>
        <p style="margin: 4px 0 0; color: #475569;">Sistem Manajemen Aset MALEO &bull; Tanggal Cetak: {{ \Carbon\Carbon::now()->translatedFormat('d F Y H:i') }} WITA</p>
    </div>
    
    <table>
        <thead>
            <tr>
                <th style="width: 25px;" class="text-center">No</th>
                <th style="width: 100px;" class="text-center">Kode Ruangan</th>
                <th class="text-left">Nama Ruangan</th>
                <th style="width: 65px;" class="text-center">Kapasitas</th>
                <th style="width: 85px;" class="text-center">Lokasi/Lantai</th>
                <th style="width: 70px;" class="text-center">Status</th>
                <th class="text-left">Program Keahlian</th>
                <th style="width: 85px;" class="text-center">Foto Ruangan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($ruangans as $index => $ruangan)
            @php
                $imgSrc = $getFotoBase64($ruangan->foto);
                $statusDisplay = ucwords($ruangan->status ?? 'tersedia');
            @endphp
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td class="text-center font-mono font-bold">{{ $ruangan->kode_ruangan }}</td>
                <td class="text-left font-bold">{{ $ruangan->nama_ruangan }}</td>
                <td class="text-center">{{ $ruangan->kapasitas ? $ruangan->kapasitas . ' Orang' : '-' }}</td>
                <td class="text-center">{{ $ruangan->lantai ?? '-' }}</td>
                <td class="text-center">{{ $statusDisplay }}</td>
                <td class="text-left">{{ $ruangan->programKeahlian->nama_program_keahlian ?? '-' }}</td>
                <td class="text-center" style="padding: 4px;">
                    @if($imgSrc)
                        <img src="{{ $imgSrc }}" alt="Foto {{ $ruangan->nama_ruangan }}" class="photo-thumb">
                    @else
                        <span class="no-photo">Tidak Ada Foto</span>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{-- ===== BLOK TANDA TANGAN RESMI ===== --}}
    <div style="margin-top: 25px; page-break-inside: avoid;">
        <table class="ttd-table" style="width: 100%;">
            <tr>
                <td style="width: 60%;"></td>
                <td style="width: 40%; text-align: center;">
                    Gorontalo, {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}<br>
                    <strong>Waka Sarana &amp; Prasarana</strong>
                    <div style="height: 48px; margin: 4px auto; text-align: center;">
                        {!! \App\Services\QrCodeService::generateWakaQrHtml('ruangan') !!}
                    </div>
                    <strong><u>Sendy Trias Nugraha, S.Kom</u></strong><br>
                    NIP. 198301042015021001
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
