<script setup>
defineProps({
    landscape: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <header class="kop-surat-wrapper" :style="`text-align: center; margin: 0 0 ${landscape ? '12px' : '18px'} 0; width: 100%;`">
        <div style="display: inline-block; text-align: center; margin: 0 auto; max-width: 100%;">
            <table align="center" style="width: auto !important; border-collapse: collapse !important; border: none !important; margin: 0 auto !important; padding: 0 !important; background: transparent !important;">
                <tr style="border: none !important; background: transparent !important;">
                    <td style="width: 70px !important; vertical-align: middle !important; text-align: right !important; padding: 0 4px 0 0 !important; border: none !important; background: transparent !important;">
                        <img 
                            src="/kop-surat/images/logo-provinsi.png" 
                            style="width: 68px; height: 79px; display: block; object-fit: contain;" 
                            alt="Logo Provinsi Gorontalo"
                        />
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
                    <td style="width: 71px !important; vertical-align: middle !important; text-align: left !important; padding: 0 0 0 4px !important; border: none !important; background: transparent !important;">
                        <img 
                            src="/kop-surat/images/logo-smk.png" 
                            style="width: 69px; height: 82px; display: block; object-fit: contain;" 
                            alt="Logo SMK Negeri 1 Gorontalo"
                        />
                    </td>
                </tr>
            </table>
            <!-- Garis ganda: tebal di atas, tipis di bawah -->
            <div style="border-top: 2.5px solid #000000; border-bottom: 1px solid #000000; height: 1.5px; margin: 3px 0 0 0; width: 100%;"></div>
        </div>
    </header>
</template>
