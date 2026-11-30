<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body>
    @php
        $tglCetak = \Carbon\Carbon::now()->translatedFormat('d F Y');
        $namaUser = auth()->user()?->name ?? 'Pengurus Barang Sarpras';
        $namaBulan = $bulan ? \Carbon\Carbon::create()->month((int) $bulan)->translatedFormat('F') : null;
        $totalUnit = $rekapBarang ? $rekapBarang->sum('total_kuantitas') : 0;
        $totalNilai = $rekapBarang ? $rekapBarang->sum('total_nilai') : 0;
    @endphp

    <table>
        <thead>
            <tr>
                <th colspan="9" style="font-size: 14pt; font-weight: bold; text-align: center;">
                    LAPORAN REKAPITULASI BARANG HABIS PAKAI
                </th>
            </tr>
            <tr>
                <th colspan="9" style="font-size: 11pt; font-weight: bold; text-align: center;">
                    SMK NEGERI 1 GORONTALO
                </th>
            </tr>
            <tr>
                <th colspan="9" style="font-size: 10pt; font-weight: bold; text-align: center; color: #475569;">
                    @if($namaBulan)
                        Periode: Bulan {{ $namaBulan }} Tahun {{ $tahun ?: date('Y') }}
                    @elseif($tahun)
                        Periode: Tahun {{ $tahun }}
                    @else
                        Periode: Semua Riwayat Transaksi Laporan
                    @endif
                </th>
            </tr>
            <tr>
                <th colspan="9" style="font-size: 8pt; color: #64748b; text-align: center;">
                    Dicetak Tanggal: {{ $tglCetak }} | Oleh: {{ $namaUser }}
                </th>
            </tr>
            <tr>
                <th colspan="9"></th>
            </tr>

            <tr style="background-color: #f1f5f9; font-weight: bold; text-align: center;">
                <th style="border: 1px solid #000; text-align: center; width: 35px;">NO</th>
                <th style="border: 1px solid #000; text-align: left; width: 180px;">NAMA BARANG PERSEDIAAN</th>
                <th style="border: 1px solid #000; text-align: center; width: 100px;">KATEGORI</th>
                <th style="border: 1px solid #000; text-align: center; width: 70px;">SATUAN</th>
                <th style="border: 1px solid #000; text-align: center; width: 120px;">KEMASAN PENGADAAN</th>
                <th style="border: 1px solid #000; text-align: left; width: 220px;">RINCIAN TANGGAL &amp; JUMLAH MASUK</th>
                <th style="border: 1px solid #000; text-align: right; width: 100px;">TOTAL MASUK</th>
                <th style="border: 1px solid #000; text-align: right; width: 120px;">TOTAL NILAI PENGADAAN</th>
                <th style="border: 1px solid #000; text-align: right; width: 90px;">SISA STOK SAAT INI</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rekapBarang as $index => $item)
                @php
                    $riwayatLines = [];
                    if (!empty($item['riwayat_masuk'])) {
                        foreach ($item['riwayat_masuk'] as $rw) {
                            $line = "• " . $rw['tanggal'] . ": +" . number_format((int)($rw['jumlah'] ?? 0), 0, ',', '.') . " " . $rw['satuan'];
                            if (!empty($rw['kemasan'])) {
                                $line .= " (" . $rw['kemasan'] . ")";
                            }
                            $riwayatLines[] = $line;
                        }
                    }
                    $riwayatText = implode("\n", $riwayatLines);
                @endphp
                <tr>
                    <td style="border: 1px solid #000; text-align: center; font-weight: bold; vertical-align: top;">
                        {{ $index + 1 }}
                    </td>
                    <td style="border: 1px solid #000; font-weight: bold; vertical-align: top;">
                        {{ $item['nama_barang'] }}
                    </td>
                    <td style="border: 1px solid #000; text-align: center; vertical-align: top;">
                        {{ $item['kategori'] }}
                    </td>
                    <td style="border: 1px solid #000; text-align: center; vertical-align: top;">
                        {{ $item['satuan'] }}
                    </td>
                    <td style="border: 1px solid #000; text-align: center; vertical-align: top;">
                        @if($item['satuan_kemasan'] && $item['isi_per_kemasan'] > 1)
                            {{ $item['satuan_kemasan'] }} (@ {{ $item['isi_per_kemasan'] }} {{ $item['satuan'] }})
                        @else
                            {{ $item['satuan'] }}
                        @endif
                    </td>
                    <td style="border: 1px solid #000; text-align: left; vertical-align: top; white-space: pre-line;">
                        {{ $riwayatText ?: '-' }}
                    </td>
                    <td style="border: 1px solid #000; text-align: right; font-weight: bold; color: #15803d; vertical-align: top;">
                        +{{ number_format((int)($item['total_kuantitas'] ?? 0), 0, ',', '.') }} {{ $item['satuan'] }}
                    </td>
                    <td style="border: 1px solid #000; text-align: right; font-weight: bold; vertical-align: top;">
                        Rp {{ number_format((float)($item['total_nilai'] ?? 0), 0, ',', '.') }}
                    </td>
                    <td style="border: 1px solid #000; text-align: right; font-weight: bold; color: #0284c7; vertical-align: top;">
                        {{ number_format((int)($item['stok_sekarang'] ?? 0), 0, ',', '.') }} {{ $item['satuan'] }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" style="border: 1px solid #000; text-align: center; padding: 16px; color: #64748b; font-style: italic;">
                        Tidak ada catatan penerimaan persediaan barang habis pakai pada periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if($rekapBarang && $rekapBarang->count() > 0)
            <tfoot>
                <tr style="background-color: #f1f5f9; font-weight: bold;">
                    <td colspan="6" style="border: 1px solid #000; text-align: right; font-weight: bold;">
                        TOTAL KESELURUHAN ({{ $rekapBarang->count() }} JENIS BARANG):
                    </td>
                    <td style="border: 1px solid #000; text-align: right; font-weight: bold; color: #15803d;">
                        +{{ number_format($totalUnit, 0, ',', '.') }} Unit
                    </td>
                    <td style="border: 1px solid #000; text-align: right; font-weight: bold;">
                        Rp {{ number_format($totalNilai, 0, ',', '.') }}
                    </td>
                    <td style="border: 1px solid #000; text-align: center;">-</td>
                </tr>
            </tfoot>
        @endif
    </table>

    <br><br>
    <table>
        <tr>
            <td colspan="6"></td>
            <td colspan="3" style="text-align: center;">
                Gorontalo, {{ $tglCetak }}<br>
                <strong>Waka Sarana &amp; Prasarana</strong><br>
                <img src="{{ public_path('ttd waka sarpras/ttd sendy trias nugraha_wakasarpras.png') }}" width="110" height="50" /><br>
                <strong><u>Sendy Trias Nugraha, S.Kom</u></strong><br>
                NIP. 198301042015021001
            </td>
        </tr>
    </table>
</body>
</html>
