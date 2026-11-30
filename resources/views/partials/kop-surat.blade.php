@php
    $logoProvPdf = public_path('kop-surat/images/logo-provinsi-pdf.png');
    $logoProvDisk = file_exists($logoProvPdf) ? $logoProvPdf : public_path('kop-surat/images/logo-provinsi.png');

    $logoSmkPdf = public_path('kop-surat/images/logo-smk-pdf.png');
    $logoSmkDisk = file_exists($logoSmkPdf) ? $logoSmkPdf : public_path('kop-surat/images/logo-smk.png');

    $logoProvSrc = file_exists($logoProvDisk)
        ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoProvDisk))
        : asset('kop-surat/images/logo-provinsi.png');

    $logoSmkSrc = file_exists($logoSmkDisk)
        ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoSmkDisk))
        : asset('kop-surat/images/logo-smk.png');

    $isLandscape = $landscape ?? false;
@endphp

<header class="kop-surat-wrapper" style="text-align: center; margin: 0 0 {{ $isLandscape ? '10px' : '14px' }} 0; width: 100%;">
    <div style="display: inline-block; text-align: center; margin: 0 auto;">
        <table align="center" style="width: auto !important; border-collapse: collapse !important; border: none !important; margin: 0 auto !important; padding: 0 !important; background: transparent !important;">
            <tr style="border: none !important; background: transparent !important;">
                <td style="width: 70px !important; vertical-align: middle !important; text-align: right !important; padding: 0 2px 0 0 !important; border: none !important; background: transparent !important;">
                    <img src="{{ $logoProvSrc }}" 
                         style="width: 68px; height: 79px; display: block;" 
                         alt="Logo Provinsi Gorontalo">
                </td>
                <td style="vertical-align: middle !important; text-align: center !important; padding: 0 6px !important; border: none !important; background: transparent !important; white-space: nowrap;">
                    <p style="font-family: 'Bookman Old Style', 'Bookman', 'URW Bookman', 'Palatino Linotype', Georgia, serif; font-size: 14pt; font-weight: bold; margin: 0; line-height: 22px; color: #000000; text-transform: uppercase;">
                        PEMERINTAH PROVINSI GORONTALO
                    </p>
                    <p style="font-family: 'Bookman Old Style', 'Bookman', 'URW Bookman', 'Palatino Linotype', Georgia, serif; font-size: 18pt; font-weight: bold; margin: 0; line-height: 28px; color: #000000; text-transform: uppercase;">
                        DINAS PENDIDIKAN KEBUDAYAAN
                    </p>
                    <p style="font-family: 'Bookman Old Style', 'Bookman', 'URW Bookman', 'Palatino Linotype', Georgia, serif; font-size: 20pt; font-weight: bold; margin: 0; line-height: 31px; color: #000000; text-transform: uppercase;">
                        SMK NEGERI 1 GORONTALO
                    </p>
                    <p style="font-family: Cambria, Caladea, Georgia, serif; font-style: italic; font-size: 9pt; margin: 2px 0 0 0; line-height: 14.5px; color: #000000;">
                        Jl. Ternate&nbsp; Telp. (0435) 822772&nbsp; Fax. : (0435) 822772 Kota&nbsp; Gorontalo 96125
                    </p>
                    <p style="font-family: Cambria, Caladea, Georgia, serif; font-style: italic; font-size: 9pt; margin: 2px 0 0 0; line-height: 14.5px;">
                        Website : <span style="color: #ff0000; font-style: italic;">smkn1gorontalo.sch.id</span>&nbsp;
                        E-mail : <span style="color: #0000ff; font-style: italic; text-decoration: underline;">smkn1gtlo@yahoo.co.id</span>
                    </p>
                </td>
                <td style="width: 71px !important; vertical-align: middle !important; text-align: left !important; padding: 0 0 0 2px !important; border: none !important; background: transparent !important;">
                    <img src="{{ $logoSmkSrc }}" 
                         style="width: 69px; height: 82px; display: block;" 
                         alt="Logo SMK Negeri 1 Gorontalo">
                </td>
            </tr>
        </table>
        <!-- Garis ganda: tebal di atas, tipis di bawah -->
        <div style="border-top: 2.5px solid #000000; border-bottom: 1px solid #000000; height: 1.5px; margin: 3px 0 0 0; width: 100%;"></div>
    </div>
</header>
