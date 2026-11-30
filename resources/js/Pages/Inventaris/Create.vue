<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import { compressImage } from '@/Utils/imageCompressor';
import { useToast } from '@/Composables/useToast';
import { Calculator, ArrowLeft, Save, Info } from 'lucide-vue-next';

const { addToast } = useToast();

const props = defineProps({
    existingNames:         { type: Array, default: () => [] },
    existingAssets:        { type: Array, default: () => [] },
    latestRegisters:       { type: Object, default: () => ({}) },
    latestRegistersByName: { type: Object, default: () => ({}) },
    ruangansProp:          { type: Array, default: () => [] },
    gurusProp:             { type: Array, default: () => [] },
    programKeahliansProp:  { type: Array, default: () => [] },
    defaultJenis:          { type: String, default: 'modal' },
});

const form = useForm({
    nama_aset: '',
    kode_barang: '',
    metode_pencatatan: 'satuan', // 'kolektif' | 'satuan'
    nomor_registers: [''],
    merek_tipe: '',
    spesifikasi: '',
    kategori: props.defaultJenis === 'habis-pakai' ? 'Perlengkapan' : 'Elektronik',
    jenis: props.defaultJenis === 'habis-pakai' ? 'Barang Habis Pakai' : 'Modal',
    jumlah: 1,
    jumlah_kemasan: 1,
    satuan_kemasan: 'Box',
    isi_per_kemasan: 1,
    satuan: props.defaultJenis === 'habis-pakai' ? 'Pcs' : 'Unit',
    harga_kemasan: '',
    harga_satuan_perolehan: '',
    nilai_perolehan: 0,
    cara_perolehan: '',
    tanggal_perolehan: '',
    tahun_pengadaan: new Date().getFullYear().toString(),
    ba: '',
    keterangan: '',
    program_keahlian_id: '',
    ruangan_id: '',
    nama_ruangan_manual: '',
    penanggung_jawab: '',
    kondisi_barang: 'Baik',
    catatan_lapangan: '',
    dokumentasi: null,
    tanggal_kadaluarsa: '',
    batas_stok_minimum: 0,
});

const isHabisPakai = computed(() => form.jenis === 'Barang Habis Pakai');

// Mode Input Ruangan (Dropdown vs Manual)
const isManualRuangan = ref(false);

function setRuanganMode(manual) {
    isManualRuangan.value = manual;
    if (manual) {
        if (form.ruangan_id) {
            const found = props.ruangansProp.find(r => String(r.id) === String(form.ruangan_id));
            if (found) {
                form.nama_ruangan_manual = found.nama_ruangan;
            } else if (typeof form.ruangan_id === 'string') {
                form.nama_ruangan_manual = form.ruangan_id;
            }
        }
        form.ruangan_id = '';
    } else {
        if (form.nama_ruangan_manual) {
            const found = props.ruangansProp.find(r => r.nama_ruangan.toLowerCase() === form.nama_ruangan_manual.toLowerCase());
            if (found) {
                form.ruangan_id = found.id;
            }
        }
        form.nama_ruangan_manual = '';
    }
}

// Autocomplete Nama Aset
const showSuggestions = ref(false);
const filteredSuggestions = computed(() => {
    const q = (form.nama_aset || '').toLowerCase().trim();
    if (!q) return props.existingNames.slice(0, 8);
    return props.existingNames
        .filter(n => n.toLowerCase().includes(q))
        .slice(0, 8);
});

function onNamaFocus() {
    if (props.existingNames.length > 0) showSuggestions.value = true;
}

function onNamaBlur() {
    setTimeout(() => { showSuggestions.value = false; }, 160);
}

function selectSuggestion(name) {
    form.nama_aset = name;
    showSuggestions.value = false;
    applyExistingAsset(name);
}

function applyExistingAsset(name) {
    if (!name || isHabisPakai.value) return;
    const match = props.existingAssets.find(a => (a.nama_aset || '').toLowerCase() === name.toLowerCase());
    if (match) {
        if (match.kode_barang) {
            form.kode_barang = match.kode_barang;
            isKodeManuallyEdited.value = true;
        }
        if (match.kategori) form.kategori = match.kategori;
        if (match.satuan) form.satuan = match.satuan;
        if (match.merek_tipe && !form.merek_tipe) form.merek_tipe = match.merek_tipe;
        autoGenerateRegisters();
    }
}

const currentMaxReg = computed(() => {
    if (isHabisPakai.value) return 0;
    const kb = (form.kode_barang || '').trim();
    if (kb && props.latestRegisters && props.latestRegisters[kb] !== undefined) {
        return Number(props.latestRegisters[kb]) || 0;
    }
    const nm = (form.nama_aset || '').trim();
    if (nm && props.latestRegistersByName && props.latestRegistersByName[nm] !== undefined) {
        return Number(props.latestRegistersByName[nm]) || 0;
    }
    return 0;
});

const isKodeManuallyEdited = ref(false);
const variedCodeCounter = ref(0);

// Basis data klasifikasi variasi kode KIB (Bidang.Kelompok.Objek) dengan angka-angka yang bervariasi
function getCategoryCodeCandidates(kategori, namaAset) {
    const nama = (namaAset || '').toLowerCase();
    const kat = (kategori || '').toLowerCase();

    // 1. ELEKTRONIK & IT (Komputer, Display, Sound, Jaringan, Komunikasi)
    if (kat.includes('elektronik') || kat.includes('komputer') || kat.includes('teknologi') || /\b(it|tik)\b/.test(kat)) {
        if (nama.includes('laptop') || nama.includes('notebook') || nama.includes('macbook')) {
            return [
                { prefix: '3.05.02.06', start: 12 },
                { prefix: '3.05.01.05', start: 3 },
                { prefix: '3.05.02.01', start: 24 },
                { prefix: '3.05.03.04', start: 35 },
            ];
        }
        if (nama.includes('pc') || nama.includes('komputer') || nama.includes('desktop') || nama.includes('all in one') || nama.includes('aio') || nama.includes('imac')) {
            return [
                { prefix: '3.05.01.04', start: 8 },
                { prefix: '3.05.01.05', start: 2 },
                { prefix: '3.05.02.05', start: 18 },
                { prefix: '3.05.02.02', start: 27 },
            ];
        }
        if (nama.includes('server') || nama.includes('rack') || nama.includes('nas')) {
            return [
                { prefix: '3.05.01.01', start: 5 },
                { prefix: '3.05.03.01', start: 14 },
                { prefix: '3.06.02.04', start: 23 },
            ];
        }
        if (nama.includes('router') || nama.includes('switch') || nama.includes('hub') || nama.includes('access point') || nama.includes('mikrotik') || nama.includes('jaringan') || nama.includes('lan')) {
            return [
                { prefix: '3.05.03.02', start: 7 },
                { prefix: '3.05.03.01', start: 21 },
                { prefix: '3.06.02.04', start: 11 },
                { prefix: '3.05.01.07', start: 32 },
            ];
        }
        if (nama.includes('printer') || nama.includes('plotter') || nama.includes('cetak')) {
            return [
                { prefix: '3.05.02.01', start: 4 },
                { prefix: '3.05.01.06', start: 16 },
                { prefix: '3.05.02.02', start: 25 },
            ];
        }
        if (nama.includes('scanner') || nama.includes('fotocopy') || nama.includes('mesin foto')) {
            return [
                { prefix: '3.05.02.02', start: 9 },
                { prefix: '3.05.01.07', start: 18 },
                { prefix: '3.05.02.06', start: 29 },
            ];
        }
        if (nama.includes('proyektor') || nama.includes('projector') || nama.includes('infocus') || nama.includes('screen') || nama.includes('layar proyektor')) {
            return [
                { prefix: '3.06.01.02', start: 6 },
                { prefix: '3.06.01.03', start: 15 },
                { prefix: '3.05.02.04', start: 28 },
            ];
        }
        if (nama.includes('tv') || nama.includes('televisi') || nama.includes('display') || nama.includes('monitor') || nama.includes('smart tv')) {
            return [
                { prefix: '3.06.01.07', start: 8 },
                { prefix: '3.05.02.05', start: 22 },
                { prefix: '3.06.01.02', start: 35 },
            ];
        }
        if (nama.includes('kamera') || nama.includes('camera') || nama.includes('dslr') || nama.includes('mirrorless') || nama.includes('handycam') || nama.includes('camcorder') || nama.includes('video')) {
            return [
                { prefix: '3.06.01.04', start: 5 },
                { prefix: '3.06.02.03', start: 12 },
                { prefix: '3.06.01.08', start: 26 },
            ];
        }
        if (nama.includes('cctv') || nama.includes('webcam') || nama.includes('ip cam')) {
            return [
                { prefix: '3.06.02.03', start: 7 },
                { prefix: '3.05.03.03', start: 19 },
                { prefix: '3.06.01.08', start: 31 },
            ];
        }
        if (nama.includes('sound') || nama.includes('speaker') || nama.includes('audio') || nama.includes('mixer') || nama.includes('amplifier')) {
            return [
                { prefix: '3.06.01.05', start: 11 },
                { prefix: '3.06.01.01', start: 26 },
                { prefix: '3.06.02.02', start: 37 },
            ];
        }
        if (nama.includes('mic') || nama.includes('microphone') || nama.includes('wireless mic')) {
            return [
                { prefix: '3.06.01.06', start: 4 },
                { prefix: '3.06.01.01', start: 18 },
                { prefix: '3.06.02.01', start: 29 },
            ];
        }
        if (nama.includes('ac') || nama.includes('air conditioner') || nama.includes('pendingin')) {
            return [
                { prefix: '3.05.02.04', start: 14 },
                { prefix: '3.05.02.01', start: 28 },
                { prefix: '3.05.01.09', start: 42 },
            ];
        }
        if (nama.includes('kipas') || nama.includes('fan') || nama.includes('blower') || nama.includes('exhaust')) {
            return [
                { prefix: '3.05.02.04', start: 7 },
                { prefix: '3.05.02.03', start: 16 },
                { prefix: '3.05.01.08', start: 25 },
            ];
        }
        if (nama.includes('ups') || nama.includes('stabilizer') || nama.includes('accu') || nama.includes('baterai')) {
            return [
                { prefix: '3.05.01.08', start: 5 },
                { prefix: '3.05.03.04', start: 12 },
                { prefix: '3.03.02.05', start: 23 },
            ];
        }
        return [
            { prefix: '3.05.02.08', start: 11 },
            { prefix: '3.06.01.09', start: 24 },
            { prefix: '3.05.03.05', start: 37 },
            { prefix: '3.05.01.05', start: 49 },
        ];
    }

    // 2. FURNITUR & MEBEL
    if (kat.includes('furnitur') || kat.includes('mebel')) {
        if (nama.includes('kursi') || nama.includes('chair') || nama.includes('bangku') || nama.includes('sofa')) {
            return [
                { prefix: '3.05.01.03', start: 4 },
                { prefix: '3.05.01.04', start: 16 },
                { prefix: '3.05.02.01', start: 28 },
                { prefix: '3.05.02.06', start: 43 },
            ];
        }
        if (nama.includes('meja') || nama.includes('desk') || nama.includes('table')) {
            return [
                { prefix: '3.05.01.02', start: 6 },
                { prefix: '3.05.01.04', start: 19 },
                { prefix: '3.05.02.02', start: 32 },
                { prefix: '3.05.02.05', start: 47 },
            ];
        }
        if (nama.includes('lemari') || nama.includes('rak') || nama.includes('filing') || nama.includes('brankas') || nama.includes('etalase')) {
            return [
                { prefix: '3.05.01.06', start: 8 },
                { prefix: '3.05.01.04', start: 25 },
                { prefix: '3.05.02.03', start: 41 },
                { prefix: '3.05.01.07', start: 58 },
            ];
        }
        if (nama.includes('papan') || nama.includes('whiteboard') || nama.includes('blackboard') || nama.includes('softboard')) {
            return [
                { prefix: '3.05.01.08', start: 5 },
                { prefix: '3.05.01.01', start: 17 },
                { prefix: '3.05.02.05', start: 33 },
            ];
        }
        if (nama.includes('podium') || nama.includes('mimbar') || nama.includes('partisi') || nama.includes('sekat')) {
            return [
                { prefix: '3.05.01.09', start: 3 },
                { prefix: '3.05.01.04', start: 21 },
                { prefix: '3.05.02.07', start: 36 },
            ];
        }
        return [
            { prefix: '3.05.01.04', start: 7 },
            { prefix: '3.05.02.01', start: 22 },
            { prefix: '3.05.01.02', start: 38 },
        ];
    }

    // 3. KENDARAAN & ANGKUTAN
    if (kat.includes('kendaraan') || kat.includes('transportasi') || kat.includes('angkutan')) {
        if (nama.includes('motor') || nama.includes('roda dua') || nama.includes('matic') || nama.includes('bebek')) {
            return [
                { prefix: '3.02.01.04', start: 6 },
                { prefix: '3.02.01.05', start: 18 },
                { prefix: '3.02.01.02', start: 31 },
            ];
        }
        if (nama.includes('mobil') || nama.includes('bus') || nama.includes('minibus') || nama.includes('roda empat') || nama.includes('truk')) {
            return [
                { prefix: '3.02.01.01', start: 4 },
                { prefix: '3.02.01.02', start: 12 },
                { prefix: '3.02.01.03', start: 24 },
            ];
        }
        if (nama.includes('sepeda') || nama.includes('onthel') || nama.includes('gowes')) {
            return [
                { prefix: '3.02.02.01', start: 5 },
                { prefix: '3.02.02.02', start: 16 },
            ];
        }
        return [
            { prefix: '3.02.01.02', start: 8 },
            { prefix: '3.02.01.04', start: 23 },
        ];
    }

    // 4. PERLENGKAPAN, ALAT BENGKEL & PRAKTIK
    if (kat.includes('perlengkapan') || kat.includes('peralatan') || kat.includes('bengkel') || kat.includes('praktik')) {
        if (nama.includes('bubut') || nama.includes('cnc') || nama.includes('milling')) {
            return [
                { prefix: '3.03.01.02', start: 7 },
                { prefix: '3.03.01.01', start: 19 },
                { prefix: '3.03.02.04', start: 32 },
            ];
        }
        if (nama.includes('las') || nama.includes('inverter') || nama.includes('trafo')) {
            return [
                { prefix: '3.03.01.03', start: 6 },
                { prefix: '3.03.02.01', start: 18 },
                { prefix: '3.03.01.06', start: 31 },
            ];
        }
        if (nama.includes('bor') || nama.includes('gerinda') || nama.includes('pasah') || nama.includes('potong') || nama.includes('drill')) {
            return [
                { prefix: '3.03.01.04', start: 5 },
                { prefix: '3.03.02.03', start: 21 },
                { prefix: '3.03.01.01', start: 34 },
            ];
        }
        if (nama.includes('genset') || nama.includes('generator') || nama.includes('diesel')) {
            return [
                { prefix: '3.03.02.01', start: 4 },
                { prefix: '3.03.02.02', start: 15 },
                { prefix: '3.03.01.08', start: 28 },
            ];
        }
        if (nama.includes('tool') || nama.includes('kunci') || nama.includes('perkakas') || nama.includes('tang') || nama.includes('palu') || nama.includes('obeng')) {
            return [
                { prefix: '3.03.03.01', start: 12 },
                { prefix: '3.03.03.02', start: 27 },
                { prefix: '3.03.01.07', start: 41 },
            ];
        }
        if (nama.includes('olahraga') || nama.includes('bola') || nama.includes('basket') || nama.includes('futsal') || nama.includes('voli') || nama.includes('raket') || nama.includes('matras') || nama.includes('tenis')) {
            return [
                { prefix: '3.07.02.01', start: 8 },
                { prefix: '3.07.02.02', start: 23 },
                { prefix: '3.05.01.03', start: 39 },
            ];
        }
        if (nama.includes('musik') || nama.includes('gitar') || nama.includes('piano') || nama.includes('keyboard') || nama.includes('drum') || nama.includes('gamelan') || nama.includes('bass')) {
            return [
                { prefix: '3.06.03.02', start: 6 },
                { prefix: '3.06.03.01', start: 19 },
                { prefix: '3.06.03.03', start: 34 },
            ];
        }
        if (nama.includes('vacuum') || nama.includes('sapu') || nama.includes('pel') || nama.includes('kebersihan') || nama.includes('polisher')) {
            return [
                { prefix: '3.05.02.03', start: 9 },
                { prefix: '3.05.02.04', start: 22 },
                { prefix: '3.05.01.08', start: 37 },
            ];
        }
        if (nama.includes('dispenser') || nama.includes('kulkas') || nama.includes('lemari es') || nama.includes('kompor') || nama.includes('dapur')) {
            return [
                { prefix: '3.05.02.02', start: 8 },
                { prefix: '3.05.02.01', start: 25 },
                { prefix: '3.05.02.06', start: 41 },
            ];
        }
        if (nama.includes('lab') || nama.includes('mikroskop') || nama.includes('neraca') || nama.includes('praktikum') || nama.includes('ipa') || nama.includes('biologi') || nama.includes('kimia') || nama.includes('fisika')) {
            return [
                { prefix: '3.08.01.02', start: 7 },
                { prefix: '3.08.01.04', start: 21 },
                { prefix: '3.08.02.01', start: 38 },
            ];
        }
        return [
            { prefix: '3.03.01.02', start: 9 },
            { prefix: '3.07.02.01', start: 24 },
            { prefix: '3.06.03.02', start: 39 },
            { prefix: '3.05.02.03', start: 51 },
        ];
    }

    // 5. BANGUNAN & GEDUNG
    if (kat.includes('bangunan') || kat.includes('gedung')) {
        return [
            { prefix: '4.01.01.01', start: 4 },
            { prefix: '4.01.01.02', start: 15 },
            { prefix: '4.01.02.01', start: 27 },
            { prefix: '4.01.01.05', start: 41 },
        ];
    }

    // 6. TANAH & LAHAN
    if (kat.includes('tanah') || kat.includes('lahan')) {
        return [
            { prefix: '2.01.01.01', start: 2 },
            { prefix: '2.01.02.01', start: 9 },
            { prefix: '2.01.01.03', start: 17 },
        ];
    }

    // DEFAULT JIKA KATEGORI LAINNYA
    return [
        { prefix: '3.08.01.01', start: 11 },
        { prefix: '3.05.02.08', start: 24 },
        { prefix: '3.06.01.09', start: 38 },
        { prefix: '3.03.02.07', start: 53 },
    ];
}

function generateVariedKodeBarang(kategori, namaAset, cycle = false) {
    if (isHabisPakai.value) {
        const n = (namaAset || '').toLowerCase();
        let pfx = 'BHP-GEN';
        if (n.includes('kertas') || n.includes('hvs') || n.includes('buku')) pfx = 'ATK-KRT';
        else if (n.includes('pena') || n.includes('pulpen') || n.includes('spidol') || n.includes('pensil')) pfx = 'ATK-ATK';
        else if (n.includes('tinta') || n.includes('toner') || n.includes('catridge')) pfx = 'ATK-TNR';
        else if (n.includes('sabun') || n.includes('pembersih') || n.includes('pel') || n.includes('sapu')) pfx = 'KBR-BRS';
        else if (n.includes('air') || n.includes('kopi') || n.includes('teh') || n.includes('snack')) pfx = 'KNS-MKN';
        const rnd = String(Math.floor(100 + Math.random() * 900));
        return `${pfx}-${rnd}`;
    }

    const candidates = getCategoryCodeCandidates(kategori, namaAset);

    if (cycle) {
        variedCodeCounter.value++;
    }

    const idx = variedCodeCounter.value % candidates.length;
    const selected = candidates[idx];
    const prefix = selected.prefix;

    // Ambil daftar kode barang yang sudah ada dengan prefix yang sama
    const matching = (props.existingAssets || []).filter(a => a.kode_barang && a.kode_barang.startsWith(prefix));
    const usedSeqs = matching.map(a => {
        const parts = (a.kode_barang || '').split('.');
        return Number(parts[parts.length - 1]) || 0;
    });

    let seq = selected.start + Math.floor(variedCodeCounter.value / candidates.length) * 5;
    while (usedSeqs.includes(seq)) {
        seq++;
    }

    return `${prefix}.${String(seq).padStart(3, '0')}`;
}

function fillVariedKodeBarang() {
    form.kode_barang = generateVariedKodeBarang(form.kategori, form.nama_aset, true);
    autoGenerateRegisters();
}

const isMetodeManuallySelected = ref(false);

function selectMetodePencatatan(metode) {
    form.metode_pencatatan = metode;
    isMetodeManuallySelected.value = true;
    autoGenerateRegisters();
}

// Watcher untuk update auto-kode barang & rekomendasi metode jika belum diubah manual oleh user
watch([() => form.kategori, () => form.nama_aset], ([newKat, newNama]) => {
    if (!isKodeManuallyEdited.value && !isHabisPakai.value) {
        form.kode_barang = generateVariedKodeBarang(newKat, newNama);
    }
    if (!isMetodeManuallySelected.value && !isHabisPakai.value) {
        if (newKat === 'Furnitur') {
            form.metode_pencatatan = 'kolektif';
        } else if (newKat === 'Elektronik' || newKat === 'Kendaraan') {
            form.metode_pencatatan = 'satuan';
        }
    }
}, { immediate: true });

function autoGenerateRegisters() {
    if (isHabisPakai.value) return;
    const maxReg = currentMaxReg.value;
    const jml = Math.max(1, Number(form.jumlah) || 1);
    form.nomor_registers = [];
    if (form.metode_pencatatan === 'kolektif') {
        form.nomor_registers.push(String(maxReg + 1).padStart(4, '0'));
    } else {
        for (let i = 0; i < jml; i++) {
            form.nomor_registers.push(String(maxReg + i + 1).padStart(4, '0'));
        }
    }
}

const previewStartReg = computed(() => {
    const start = (currentMaxReg.value || 0) + 1;
    return String(start).padStart(4, '0');
});

const previewEndReg = computed(() => {
    const jml = Math.max(1, Number(form.jumlah) || 1);
    const end = (currentMaxReg.value || 0) + jml;
    return String(end).padStart(4, '0');
});

const registerRangeSummary = computed(() => {
    const jml = Math.max(1, Number(form.jumlah) || 1);
    if (form.metode_pencatatan === 'kolektif') {
        if (jml === 1) {
            return `#${previewStartReg.value} (1 ${form.satuan || 'Unit'})`;
        }
        return `#${previewStartReg.value} s/d #${previewEndReg.value} (Kolektif ${jml} ${form.satuan || 'Unit'})`;
    }
    if (jml === 1) {
        return `#${previewStartReg.value}`;
    }
    return `#${previewStartReg.value} s/d #${previewEndReg.value} (${jml} Unit Terpisah)`;
});

const effectiveKodeBarang = computed(() => {
    if (form.kode_barang && form.kode_barang.trim()) {
        return form.kode_barang.trim();
    }
    return generateVariedKodeBarang(form.kategori, form.nama_aset);
});

const effectiveKodeUnitSummary = computed(() => {
    const kb = effectiveKodeBarang.value;
    const jml = Math.max(1, Number(form.jumlah) || 1);
    if (form.metode_pencatatan === 'kolektif') {
        if (jml === 1) {
            return `${kb}.${previewStartReg.value}`;
        }
        return `${kb}.${previewStartReg.value}-${previewEndReg.value}`;
    }
    if (jml === 1) {
        return `${kb}.${previewStartReg.value}`;
    }
    return `${kb}.${previewStartReg.value} s/d ${kb}.${previewEndReg.value}`;
});

// Watcher untuk sinkronisasi otomatis nomor_register di background
watch([() => form.jumlah, () => form.kode_barang, () => form.nama_aset], () => {
    autoGenerateRegisters();
}, { immediate: true });

// Opsi Pilihan (Reaktif terhadap Jenis Aset)
const kategoriList = computed(() => {
    return form.jenis === 'Barang Habis Pakai' 
        ? ['ATK', 'Perlengkapan Kebersihan', 'Tinta & Toner', 'Konsumsi', 'Lainnya']
        : ['Elektronik', 'Furnitur', 'Perlengkapan', 'Kendaraan', 'Bangunan', 'Lainnya'];
});

const jenisList = ['Modal', 'Barang Habis Pakai'];

const satuanList = computed(() => {
    return form.jenis === 'Barang Habis Pakai'
        ? ['Pcs', 'Buah', 'Lembar', 'Rim', 'Batang', 'Botol', 'Buku', 'Set', 'Pack', 'Roll', 'Lainnya']
        : ['Unit', 'Buah', 'Set', 'Lembar', 'Rim', 'Kg', 'Meter', 'Pasang', 'Paket', 'Lainnya'];
});

const satuanKemasanList = ['Box', 'Rim', 'Dus', 'Pack', 'Lusin', 'Botol', 'Roll', 'Kodi', 'Lainnya'];

const caraPerolehanList = ['APBN', 'APBD', 'Komite Sekolah', 'Hibah', 'Lainnya'];
const kondisiList = ['Baik', 'Rusak Ringan', 'Rusak Berat'];

// Handler Pilihan "Lainnya" agar dapat diisi manual oleh user
const selectedKategori = ref(form.kategori || (props.defaultJenis === 'habis-pakai' ? 'Perlengkapan' : 'Elektronik'));
const customKategori = ref('');

const selectedSatuan = ref(form.satuan || (props.defaultJenis === 'habis-pakai' ? 'Pcs' : 'Unit'));
const customSatuan = ref('');

const selectedSatuanKemasan = ref(form.satuan_kemasan || 'Box');
const customSatuanKemasan = ref('');

const selectedCaraPerolehan = ref(form.cara_perolehan || '');
const customCaraPerolehan = ref('');

watch([selectedKategori, customKategori], ([sel, cust]) => {
    form.kategori = sel === 'Lainnya' ? (cust.trim() || 'Lainnya') : sel;
});

watch([selectedSatuan, customSatuan], ([sel, cust]) => {
    form.satuan = sel === 'Lainnya' ? (cust.trim() || 'Lainnya') : sel;
});

watch([selectedSatuanKemasan, customSatuanKemasan], ([sel, cust]) => {
    form.satuan_kemasan = sel === 'Lainnya' ? (cust.trim() || 'Lainnya') : sel;
});

watch([selectedCaraPerolehan, customCaraPerolehan], ([sel, cust]) => {
    if (!isHabisPakai.value) {
        form.cara_perolehan = sel === 'Lainnya' ? (cust.trim() || 'Lainnya') : sel;
    }
});

// Auto kalkulasi total stok unit (jumlah) untuk BHP
watch([() => form.jumlah_kemasan, () => form.isi_per_kemasan, isHabisPakai], ([jk, isi, bhp]) => {
    if (bhp) {
        const k = Math.max(1, Number(jk) || 1);
        const i = Math.max(1, Number(isi) || 1);
        form.jumlah = k * i;
    }
}, { immediate: true });

function recalculateBhpPrices() {
    if (!isHabisPakai.value) return;
    const hk = Number(form.harga_kemasan) || 0;
    const isi = Math.max(1, Number(form.isi_per_kemasan) || 1);
    const jk = Math.max(1, Number(form.jumlah_kemasan) || 1);
    
    if (hk > 0) {
        form.harga_satuan_perolehan = Math.round(hk / isi);
        form.nilai_perolehan = hk * jk;
    } else if (form.harga_satuan_perolehan) {
        form.nilai_perolehan = Number(form.harga_satuan_perolehan) * (jk * isi);
    }
}

watch([() => form.isi_per_kemasan, () => form.jumlah_kemasan], () => {
    if (isHabisPakai.value && form.harga_kemasan) {
        recalculateBhpPrices();
    }
});

watch([() => form.harga_satuan_perolehan, () => form.jumlah], ([harga, jml]) => {
    if (!isHabisPakai.value) {
        const h = Number(harga) || 0;
        const j = Number(jml) || 0;
        form.nilai_perolehan = h * j;
    }
});

// Sinkronisasi otomatis Tahun Pengadaan dari Tanggal Perolehan
watch(() => form.tanggal_perolehan, (val) => {
    if (val && val.includes('-')) {
        const yr = val.split('-')[0];
        if (yr && yr.length === 4) {
            form.tahun_pengadaan = yr;
        }
    }
});

// Format Rupiah Input Helper
const formattedHargaSatuan = ref('');
function onHargaInput(e) {
    const raw = e.target.value.replace(/\D/g, '');
    form.harga_satuan_perolehan = raw ? Number(raw) : '';
    formattedHargaSatuan.value = raw ? new Intl.NumberFormat('id-ID').format(raw) : '';
    if (isHabisPakai.value && !form.harga_kemasan) {
        const isi = Math.max(1, Number(form.isi_per_kemasan) || 1);
        form.harga_kemasan = form.harga_satuan_perolehan ? form.harga_satuan_perolehan * isi : '';
        formattedHargaKemasan.value = form.harga_kemasan ? new Intl.NumberFormat('id-ID').format(form.harga_kemasan) : '';
        form.nilai_perolehan = (form.harga_satuan_perolehan || 0) * form.jumlah;
    }
}

const formattedHargaKemasan = ref('');
function onHargaKemasanInput(e) {
    const raw = e.target.value.replace(/\D/g, '');
    form.harga_kemasan = raw ? Number(raw) : '';
    formattedHargaKemasan.value = raw ? new Intl.NumberFormat('id-ID').format(raw) : '';
    recalculateBhpPrices();
}

function formatRupiah(val) {
    if (!val || isNaN(val)) return 'Rp 0';
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val);
}

watch(isHabisPakai, (val) => {
    if (val) {
        form.kode_barang = '';
        form.nomor_registers = [];
        selectedKategori.value = 'Perlengkapan';
        customKategori.value = '';
        selectedSatuan.value = 'Pcs';
        customSatuan.value = '';
        selectedSatuanKemasan.value = 'Box';
        customSatuanKemasan.value = '';
        form.isi_per_kemasan = 1;
        form.jumlah_kemasan = 1;
        form.jumlah = 1;
    } else {
        selectedKategori.value = 'Elektronik';
        customKategori.value = '';
        selectedSatuan.value = 'Unit';
        customSatuan.value = '';
        if (caraPerolehanList.filter(c => c !== 'Lainnya').includes(form.cara_perolehan)) {
            selectedCaraPerolehan.value = form.cara_perolehan;
            customCaraPerolehan.value = '';
        } else if (form.cara_perolehan) {
            selectedCaraPerolehan.value = 'Lainnya';
            customCaraPerolehan.value = form.cara_perolehan;
        }
    }
});

// File Upload Handling
const filePreview = ref(null);
const fileName = ref('');
const isImage = ref(false);
const isCompressing = ref(false);

async function handleFileChange(e) {
    const file = e.target.files[0];
    if (!file) return;

    if (!file.type.startsWith('image/')) {
        addToast('Hanya berkas gambar (JPG, JPEG, PNG, WebP) yang diperbolehkan.', 'warning');
        e.target.value = '';
        return;
    }

    try {
        isCompressing.value = true;
        const result = await compressImage(file, { targetSizeKB: 200 });
        form.dokumentasi = result.file;
        fileName.value = `${result.file.name} (${(result.size / 1024).toFixed(0)} KB)`;
        isImage.value = true;
        filePreview.value = result.preview;
    } catch (err) {
        addToast('Gagal mengompresi gambar: ' + err.message, 'error');
        e.target.value = '';
    } finally {
        isCompressing.value = false;
    }
}

function removeFile() {
    form.dokumentasi = null;
    fileName.value = '';
    filePreview.value = null;
    isImage.value = false;
}

function handleSubmit() {
    form.post('/inventaris?jenis=' + (isHabisPakai.value ? 'habis-pakai' : 'modal'), {
        forceFormData: true,
        onError: (errors) => {
            const firstErr = Object.values(errors)[0] || 'Gagal menyimpan aset. Periksa kembali kelengkapan form.';
            addToast(firstErr, 'error');
        }
    });
}

// Webcam Handling
const showWebcam = ref(false);
const videoRef = ref(null);
const streamRef = ref(null);

async function openWebcam() {
    showWebcam.value = true;
    try {
        const stream = await navigator.mediaDevices.getUserMedia({ 
            video: { 
                facingMode: { ideal: 'environment' },
                width: { ideal: 1280 },
                height: { ideal: 720 }
            } 
        });
        streamRef.value = stream;
        // Wait for video element to render in Teleport
        setTimeout(() => {
            if (videoRef.value) {
                videoRef.value.srcObject = stream;
            }
        }, 100);
    } catch (err) {
        addToast('Tidak dapat mengakses kamera. Pastikan izin kamera telah diberikan atau perangkat Anda memiliki kamera.', 'error');
        closeWebcam();
    }
}

function closeWebcam() {
    if (streamRef.value) {
        streamRef.value.getTracks().forEach(track => track.stop());
        streamRef.value = null;
    }
    showWebcam.value = false;
}

async function captureWebcam() {
    if (!videoRef.value) return;
    const canvas = document.createElement('canvas');
    canvas.width = videoRef.value.videoWidth || 1280;
    canvas.height = videoRef.value.videoHeight || 720;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(videoRef.value, 0, 0, canvas.width, canvas.height);
    
    canvas.toBlob(async (blob) => {
        if (!blob) return;
        const rawFile = new File([blob], `Kamera_${Date.now()}.jpg`, { type: 'image/jpeg' });
        closeWebcam();

        try {
            isCompressing.value = true;
            const result = await compressImage(rawFile, { targetSizeKB: 200 });
            form.dokumentasi = result.file;
            fileName.value = `${result.file.name} (${(result.size / 1024).toFixed(0)} KB)`;
            isImage.value = true;
            filePreview.value = result.preview;
        } catch (err) {
            addToast('Gagal memproses foto kamera: ' + err.message, 'error');
        } finally {
            isCompressing.value = false;
        }
    }, 'image/jpeg', 0.95);
}
</script>

<template>
    <Head :title="isHabisPakai ? 'Tambah Barang Habis Pakai' : 'Tambah Aset KIB'" />
    <AuthenticatedLayout :page-title="isHabisPakai ? 'Tambah Barang Habis Pakai' : 'Tambah Aset KIB'">

        <div class="max-w-4xl mx-auto space-y-6">

            <!-- Header Navigasi & Judul Bersih -->
            <div class="flex items-center gap-3">
                <Link :href="isHabisPakai ? '/inventaris/habis-pakai' : '/inventaris/modal'" 
                    class="w-9 h-9 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] hover:bg-slate-50 dark:hover:bg-[#1f293d] flex items-center justify-center text-slate-600 dark:text-slate-300 no-underline transition-colors shadow-2xs shrink-0 cursor-pointer"
                    title="Kembali">
                    <ArrowLeft class="w-4 h-4" />
                </Link>
                <div>
                    <h2 class="text-lg sm:text-xl font-extrabold text-slate-900 dark:text-slate-100 m-0">
                        {{ isHabisPakai ? 'Tambah Barang Habis Pakai' : 'Tambah Aset Baru (KIB)' }}
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 mb-0">
                        {{ isHabisPakai ? 'Catat persediaan stok barang habis pakai ke buku persediaan' : 'Daftarkan aset modal baru ke dalam buku induk inventaris' }}
                    </p>
                </div>
            </div>

            <form @submit.prevent="handleSubmit" class="space-y-6">

                    <!-- 1. IDENTITAS BARANG -->
                    <div style="background:#fff;border-radius:16px;border:1px solid #e8ecf0;padding:24px;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                        <div style="display:flex;align-items:center;gap:10px;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid #f1f5f9;">
                            <div style="width:36px;height:36px;border-radius:10px;background:#f3fbee;display:flex;align-items:center;justify-content:center;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="#499a13" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            </div>
                            <div>
                                <h3 style="font-size:15px;font-weight:700;color:#0f172a;margin:0;">{{ isHabisPakai ? 'Identitas Barang Habis Pakai' : 'Identitas Barang (KIB)' }}</h3>
                                <p style="font-size:12px;color:#94a3b8;margin:0;">{{ isHabisPakai ? 'Nama persediaan, kode SKU, merek, dan kuantitas barang' : 'Klasifikasi pemerintah, registrasi, dan data spesifikasi' }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2" style="gap:16px;">
                            <!-- Nama Aset / Barang -->
                            <div style="grid-column:1/-1;">
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">{{ isHabisPakai ? 'Nama Barang Persediaan' : 'Nama Aset / Barang' }} <span style="color:#f43f5e;">*</span></label>
                                <div style="position:relative;">
                                    <input
                                        v-model="form.nama_aset"
                                        type="text"
                                        :placeholder="isHabisPakai ? 'Contoh: Kertas HVS A4 80gr Sinar Dunia / Spidol Snowman Hitam' : 'Contoh: Mesin Bor Tangan Maktec 16mm'"
                                        autocomplete="off"
                                        @focus="onNamaFocus"
                                        @blur="onNamaBlur"
                                        style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid;font-size:13px;color:#0f172a;outline:none;transition:all 0.15s;box-sizing:border-box;"
                                        :style="`border-color:${form.errors.nama_aset ? '#f43f5e' : '#e8ecf0'};`"
                                        @focusin="$event.target.style.borderColor='#499a13'"
                                        @focusout="$event.target.style.borderColor=form.errors.nama_aset?'#f43f5e':'#e8ecf0'"
                                    />
                                    <div
                                        v-if="showSuggestions && filteredSuggestions.length > 0"
                                        style="position:absolute;top:calc(100% + 4px);left:0;right:0;background:#fff;border:1.5px solid #e8ecf0;border-radius:10px;box-shadow:0 8px 24px rgba(15,23,42,0.10);z-index:100;overflow:hidden;"
                                    >
                                        <div style="padding:6px 10px 4px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:6px;">
                                            <span style="font-size:10px;color:#94a3b8;font-weight:600;">{{ isHabisPakai ? 'SARAN NAMA BARANG TERDAFTAR' : 'SARAN NAMA ASET TERDAFTAR' }}</span>
                                        </div>
                                        <ul style="list-style:none;margin:0;padding:4px 0;max-height:180px;overflow-y:auto;">
                                            <li
                                                v-for="name in filteredSuggestions"
                                                :key="name"
                                                @mousedown.prevent="selectSuggestion(name)"
                                                style="padding:8px 14px;font-size:13px;color:#0f172a;cursor:pointer;"
                                                @mouseover="$event.currentTarget.style.background='#f1f5f9'"
                                                @mouseout="$event.currentTarget.style.background='transparent'"
                                            >
                                                {{ name }}
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                                <p v-if="form.errors.nama_aset" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.nama_aset }}</p>
                            </div>

                            <!-- Kode Barang (Hanya untuk Aset Modal) -->
                            <div v-if="!isHabisPakai">
                                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px;flex-wrap:wrap;gap:6px;">
                                    <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin:0;">
                                        Kode Barang (Identitas Nama Aset)
                                    </label>
                                    <button
                                        type="button"
                                        @click="fillVariedKodeBarang"
                                        style="font-size:11px;color:#499a13;font-weight:600;background:none;border:none;cursor:pointer;padding:0;display:inline-flex;align-items:center;gap:4px;"
                                        title="Generate kode aset bervariasi sesuai standar klasifikasi KIB"
                                    >
                                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                        Generate Variasi Kode
                                    </button>
                                </div>
                                <input
                                    v-model="form.kode_barang"
                                    @input="isKodeManuallyEdited = true"
                                    type="text"
                                    placeholder="Contoh: 3.05.01.05.001"
                                    style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                                />
                                <p style="font-size:11px;color:#64748b;margin-top:4px;">
                                    1 Kode mengidentifikasikan 1 nama/jenis aset yang sama
                                </p>
                                <p v-if="form.errors.kode_barang" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.kode_barang }}</p>
                            </div>

                            <!-- Pilihan Metode Pencatatan Aset Modal (Clean, Ringkas & Informatif) -->
                            <div v-if="!isHabisPakai" style="grid-column:1/-1;margin-top:2px;">
                                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;flex-wrap:wrap;gap:4px;">
                                    <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin:0;">
                                        Metode Pencatatan Aset Modal
                                    </label>
                                    <span style="font-size:11px;color:#64748b;">
                                        Pilih format pencatatan sesuai karakteristik fisik barang
                                    </span>
                                </div>

                                <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(280px, 1fr));gap:12px;">
                                    <!-- Opsi 1: Kolektif per Ruangan -->
                                    <div 
                                        @click="selectMetodePencatatan('kolektif')"
                                        :style="{
                                            border: form.metode_pencatatan === 'kolektif' ? '1.5px solid #499a13' : '1.5px solid #e2e8f0',
                                            background: form.metode_pencatatan === 'kolektif' ? '#fafdf9' : '#ffffff',
                                            borderRadius: '12px',
                                            padding: '12px 14px',
                                            cursor: 'pointer',
                                            transition: 'all 0.15s ease'
                                        }"
                                    >
                                        <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px;">
                                            <div 
                                                style="width:16px;height:16px;border-radius:50%;display:flex;align-items:center;justify-content:center;transition:all 0.15s;flex-shrink:0;"
                                                :style="form.metode_pencatatan === 'kolektif' 
                                                    ? 'border:4.5px solid #499a13;background:#fff;' 
                                                    : 'border:1.5px solid #cbd5e1;background:#fff;'"
                                            ></div>
                                            <span style="font-size:13px;font-weight:700;color:#0f172a;">Kolektif per Ruangan</span>
                                        </div>

                                        <p style="font-size:11.5px;color:#475569;margin:0 0 4px 24px;line-height:1.4;">
                                            1 baris data untuk total unit di kelas. KIR ruangan ringkas & 1 stiker QR code.
                                        </p>

                                        <p style="font-size:11px;color:#94a3b8;margin:0 0 0 24px;">
                                            Contoh: Meja, Kursi, Lemari Kelas, Papan Tulis.
                                        </p>
                                    </div>

                                    <!-- Opsi 2: Satuan per Unit Fisik -->
                                    <div 
                                        @click="selectMetodePencatatan('satuan')"
                                        :style="{
                                            border: form.metode_pencatatan === 'satuan' ? '1.5px solid #499a13' : '1.5px solid #e2e8f0',
                                            background: form.metode_pencatatan === 'satuan' ? '#fafdf9' : '#ffffff',
                                            borderRadius: '12px',
                                            padding: '12px 14px',
                                            cursor: 'pointer',
                                            transition: 'all 0.15s ease'
                                        }"
                                    >
                                        <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px;">
                                            <div 
                                                style="width:16px;height:16px;border-radius:50%;display:flex;align-items:center;justify-content:center;transition:all 0.15s;flex-shrink:0;"
                                                :style="form.metode_pencatatan === 'satuan' 
                                                    ? 'border:4.5px solid #499a13;background:#fff;' 
                                                    : 'border:1.5px solid #cbd5e1;background:#fff;'"
                                            ></div>
                                            <span style="font-size:13px;font-weight:700;color:#0f172a;">Satuan per Unit Fisik</span>
                                        </div>

                                        <p style="font-size:11.5px;color:#475569;margin:0 0 4px 24px;line-height:1.4;">
                                            Register & QR unik per item untuk pelacakan nomor seri, servis, dan peminjaman.
                                        </p>

                                        <p style="font-size:11px;color:#94a3b8;margin:0 0 0 24px;">
                                            Contoh: Laptop, PC, Proyektor, Mesin Praktik, Kendaraan.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Status Alokasi Register (Clean & Simple) -->
                            <div v-if="!isHabisPakai" style="grid-column:1/-1;">
                                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:9px 14px;border-radius:10px;background:#f8fafc;border:1px solid #e2e8f0;flex-wrap:wrap;">
                                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                        <span style="display:inline-block;width:7px;height:7px;border-radius:50%;" :style="form.metode_pencatatan === 'kolektif' ? 'background:#0284c7;' : 'background:#16a34a;'"></span>
                                        <span style="font-size:12px;font-weight:600;color:#475569;">
                                            {{ form.metode_pencatatan === 'kolektif' ? 'Register Kolektif Ruangan:' : 'Alokasi Register Unit:' }}
                                        </span>
                                        <span style="font-size:12px;font-weight:700;color:#0f172a;font-family:monospace;background:#ffffff;padding:2px 8px;border-radius:5px;border:1px solid #cbd5e1;">
                                            {{ registerRangeSummary }}
                                        </span>
                                        <span v-if="currentMaxReg > 0" style="font-size:11px;color:#047857;background:#ecfdf5;padding:1px 6px;border-radius:4px;border:1px solid #a7f3d0;">
                                            (Lanjutan dari unit terakhir #{{ String(currentMaxReg).padStart(4, '0') }})
                                        </span>
                                    </div>
                                    <span style="font-size:11px;font-weight:600;display:inline-flex;align-items:center;gap:4px;" :style="form.metode_pencatatan === 'kolektif' ? 'color:#0284c7;' : 'color:#15803d;'">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        {{ form.metode_pencatatan === 'kolektif' ? '1 Baris Akumulatif (1 QR)' : 'Auto-generate per Unit' }}
                                    </span>
                                </div>
                                <p v-if="form.errors.nomor_registers" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.nomor_registers }}</p>
                            </div>

                            <!-- Merek / Tipe / Produsen -->
                            <div>
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">{{ isHabisPakai ? 'Merek / Produsen' : 'Merek / Tipe' }}</label>
                                <input
                                    v-model="form.merek_tipe"
                                    type="text"
                                    :placeholder="isHabisPakai ? 'Contoh: Sinar Dunia / Snowman / Joyko / Kenko' : 'Contoh: Maktec MT60 / ASUS ExpertBook'"
                                    style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                                />
                                <p v-if="form.errors.merek_tipe" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.merek_tipe }}</p>
                            </div>

                            <!-- Spesifikasi Teknis (Modal only) -->
                            <div v-if="!isHabisPakai" style="grid-column:1/-1;">
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">Spesifikasi Teknis</label>
                                <textarea
                                    v-model="form.spesifikasi"
                                    rows="2"
                                    placeholder="Contoh: Daya 430 Watt, Chuck 16mm, Kecepatan Variabel"
                                    style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;resize:vertical;font-family:inherit;box-sizing:border-box;"
                                ></textarea>
                                <p v-if="form.errors.spesifikasi" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.spesifikasi }}</p>
                            </div>

                            <!-- FORM KHUSUS BARANG HABIS PAKAI (Multi-Unit Bertingkat) -->
                            <template v-if="isHabisPakai">
                                <div style="grid-column: 1 / -1; background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 12px; padding: 16px;">
                                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:12px;">
                                        <Package class="w-4 h-4 text-emerald-600" />
                                        <span style="font-size:12.5px;font-weight:700;color:#1e293b;">Pengemasan & Satuan Stok Persediaan</span>
                                        <span style="font-size:11px;color:#64748b;margin-left:auto;">Konversi otomatis ke satuan terkecil</span>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4" style="gap:12px;">
                                        <!-- 1. Jumlah Kemasan -->
                                        <div>
                                            <label style="display:block;font-size:11.5px;font-weight:700;color:#374151;margin-bottom:5px;">Jumlah Kemasan Masuk <span style="color:#f43f5e;">*</span></label>
                                            <input
                                                v-model.number="form.jumlah_kemasan"
                                                type="number"
                                                min="1"
                                                placeholder="1"
                                                style="width:100%;padding:9px 12px;border-radius:8px;border:1.5px solid #e2e8f0;font-size:13px;color:#0f172a;outline:none;background:#fff;box-sizing:border-box;"
                                            />
                                            <p v-if="form.errors.jumlah_kemasan" style="font-size:11px;color:#f43f5e;margin-top:3px;">{{ form.errors.jumlah_kemasan }}</p>
                                        </div>

                                        <!-- 2. Satuan Kemasan -->
                                        <div>
                                            <label style="display:block;font-size:11.5px;font-weight:700;color:#374151;margin-bottom:5px;">Satuan Kemasan (Beli) <span style="color:#f43f5e;">*</span></label>
                                            <select
                                                v-model="selectedSatuanKemasan"
                                                style="width:100%;padding:9px 12px;border-radius:8px;border:1.5px solid #e2e8f0;font-size:13px;color:#0f172a;outline:none;background:#fff;box-sizing:border-box;cursor:pointer;"
                                            >
                                                <option v-for="sk in satuanKemasanList" :key="sk" :value="sk">{{ sk }}</option>
                                            </select>
                                            <input
                                                v-if="selectedSatuanKemasan === 'Lainnya'"
                                                v-model="customSatuanKemasan"
                                                type="text"
                                                placeholder="Ketik kemasan manual..."
                                                style="width:100%;margin-top:6px;padding:8px 12px;border-radius:8px;border:1.5px solid #e2e8f0;font-size:12px;color:#0f172a;outline:none;background:#fff;box-sizing:border-box;"
                                            />
                                        </div>

                                        <!-- 3. Isi per Kemasan -->
                                        <div>
                                            <label style="display:block;font-size:11.5px;font-weight:700;color:#374151;margin-bottom:5px;">Isi dalam 1 Kemasan <span style="color:#f43f5e;">*</span></label>
                                            <input
                                                v-model.number="form.isi_per_kemasan"
                                                type="number"
                                                min="1"
                                                placeholder="12"
                                                style="width:100%;padding:9px 12px;border-radius:8px;border:1.5px solid #e2e8f0;font-size:13px;color:#0f172a;outline:none;background:#fff;box-sizing:border-box;"
                                            />
                                            <p style="font-size:10px;color:#64748b;margin-top:3px;">Misal: 1 Box isi 12</p>
                                        </div>

                                        <!-- 4. Satuan Distribusi / Terkecil -->
                                        <div>
                                            <label style="display:block;font-size:11.5px;font-weight:700;color:#374151;margin-bottom:5px;">Satuan Distribusi / Pakai <span style="color:#f43f5e;">*</span></label>
                                            <select
                                                v-model="selectedSatuan"
                                                style="width:100%;padding:9px 12px;border-radius:8px;border:1.5px solid #e2e8f0;font-size:13px;color:#0f172a;outline:none;background:#fff;box-sizing:border-box;cursor:pointer;"
                                            >
                                                <option v-for="s in satuanList" :key="s" :value="s">{{ s }}</option>
                                            </select>
                                            <input
                                                v-if="selectedSatuan === 'Lainnya'"
                                                v-model="customSatuan"
                                                type="text"
                                                placeholder="Ketik satuan pakai..."
                                                style="width:100%;margin-top:6px;padding:8px 12px;border-radius:8px;border:1.5px solid #e2e8f0;font-size:12px;color:#0f172a;outline:none;background:#fff;box-sizing:border-box;"
                                            />
                                        </div>
                                    </div>

                                    <!-- Banner Info Hasil Konversi -->
                                    <div style="margin-top:12px;padding:9px 14px;background:#fff;border:1px solid #e2e8f0;border-radius:8px;display:flex;align-items:center;gap:10px;">
                                        <span style="font-size:12px;font-weight:600;color:#475569;">Total Stok Tercatat di Sistem:</span>
                                        <span style="font-size:13px;font-weight:800;color:#0f172a;background:#f8fafc;padding:2px 10px;border-radius:6px;border:1px solid #e2e8f0;">
                                            {{ form.jumlah }} {{ form.satuan }}
                                        </span>
                                        <span style="font-size:11.5px;color:#64748b;font-weight:500;">
                                            ({{ form.jumlah_kemasan }} {{ form.satuan_kemasan }} × {{ form.isi_per_kemasan }} {{ form.satuan }})
                                        </span>
                                    </div>
                                </div>
                            </template>

                            <!-- FORM MODAL (NON-HABIS PAKAI) -->
                            <template v-else>
                                <!-- Jumlah & Satuan -->
                                <div>
                                    <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">Jumlah Unit <span style="color:#f43f5e;">*</span></label>
                                    <input
                                        v-model.number="form.jumlah"
                                        type="number"
                                        min="1"
                                        style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                                    />
                                    <p v-if="form.errors.jumlah" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.jumlah }}</p>
                                </div>

                                <div>
                                    <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">Satuan <span style="color:#f43f5e;">*</span></label>
                                    <select
                                        v-model="selectedSatuan"
                                        style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;background:#fff;box-sizing:border-box;cursor:pointer;"
                                    >
                                        <option v-for="s in satuanList" :key="s" :value="s">{{ s }}</option>
                                    </select>
                                    <input
                                        v-if="selectedSatuan === 'Lainnya'"
                                        v-model="customSatuan"
                                        type="text"
                                        placeholder="Ketik satuan manual (misal: Dus, Kodi)..."
                                        style="width:100%;margin-top:8px;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                                    />
                                    <p v-if="form.errors.satuan" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.satuan }}</p>
                                </div>
                            </template>

                            <!-- Kategori & Jenis -->
                            <div>
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">{{ isHabisPakai ? 'Kategori Barang' : 'Kategori Internal' }} <span style="color:#f43f5e;">*</span></label>
                                <select
                                    v-model="selectedKategori"
                                    style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;background:#fff;box-sizing:border-box;cursor:pointer;"
                                >
                                    <option v-for="k in kategoriList" :key="k" :value="k">{{ k }}</option>
                                </select>
                                <input
                                    v-if="selectedKategori === 'Lainnya'"
                                    v-model="customKategori"
                                    type="text"
                                    placeholder="Ketik nama kategori lainnya..."
                                    style="width:100%;margin-top:8px;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                                />
                                <p v-if="form.errors.kategori" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.kategori }}</p>
                            </div>

                            <div>
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">Jenis Aset / Modul</label>
                                <input
                                    :value="form.jenis"
                                    disabled
                                    type="text"
                                    style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;font-weight:600;color:#475569;background:#f8fafc;box-sizing:border-box;"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- 2. PEMBELIAN & NILAI -->
                    <div style="background:#fff;border-radius:16px;border:1px solid #e8ecf0;padding:24px;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                        <div style="display:flex;align-items:center;gap:10px;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid #f1f5f9;">
                            <div style="width:36px;height:36px;border-radius:10px;background:#f0fdf4;display:flex;align-items:center;justify-content:center;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="#16a34a" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </div>
                            <div>
                                <h3 style="font-size:15px;font-weight:700;color:#0f172a;margin:0;">{{ isHabisPakai ? 'Pembelian & Nilai Persediaan' : 'Perolehan & Nilai (KIB)' }}</h3>
                                <p style="font-size:12px;color:#94a3b8;margin:0;">{{ isHabisPakai ? 'Harga beli satuan, kalkulasi total nilai persediaan, dan data pemasok' : 'Harga satuan, kalkulasi otomatis nilai total, dan sumber perolehan' }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2" style="gap:16px;">
                            <!-- Cara Perolehan / Supplier -->
                            <div>
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">
                                    {{ isHabisPakai ? 'Pemasok / Suplier / Vendor' : 'Cara Perolehan' }}
                                </label>
                                <input
                                    v-if="isHabisPakai"
                                    v-model="form.cara_perolehan"
                                    type="text"
                                    placeholder="Contoh: CV. Berkah ATK / Toko Gramedia"
                                    style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                                />
                                <div v-else>
                                    <select
                                        v-model="selectedCaraPerolehan"
                                        style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;background:#fff;box-sizing:border-box;cursor:pointer;"
                                    >
                                        <option value="">Pilih Cara Perolehan</option>
                                        <option v-for="c in caraPerolehanList" :key="c" :value="c">{{ c }}</option>
                                    </select>
                                    <input
                                        v-if="selectedCaraPerolehan === 'Lainnya'"
                                        v-model="customCaraPerolehan"
                                        type="text"
                                        placeholder="Ketik cara perolehan lainnya..."
                                        style="width:100%;margin-top:8px;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                                    />
                                </div>
                                <p v-if="form.errors.cara_perolehan" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.cara_perolehan }}</p>
                            </div>

                            <!-- Tanggal Perolehan / Masuk -->
                            <div>
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">
                                    {{ isHabisPakai ? 'Tanggal Masuk / Pembelian' : 'Tanggal Perolehan' }}
                                </label>
                                <input
                                    v-model="form.tanggal_perolehan"
                                    type="date"
                                    style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                                />
                                <p v-if="form.errors.tanggal_perolehan" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.tanggal_perolehan }}</p>
                            </div>

                            <!-- Tahun Pengadaan (Modal only) -->
                            <div v-if="!isHabisPakai">
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">
                                    Tahun Pengadaan <span style="font-size:11px;font-weight:400;color:#94a3b8;">(Tahun Perolehan)</span>
                                </label>
                                <input
                                    v-model="form.tahun_pengadaan"
                                    type="number"
                                    min="1970"
                                    max="2100"
                                    placeholder="Contoh: 2025"
                                    style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                                />
                                <p v-if="form.errors.tahun_pengadaan" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.tahun_pengadaan }}</p>
                            </div>

                            <!-- Harga & Nilai BHP (Berdasarkan Kemasan & Satuan) -->
                            <template v-if="isHabisPakai">
                                <div>
                                    <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">
                                        Harga Beli per {{ form.satuan_kemasan || 'Kemasan' }} <span style="font-size:11px;color:#64748b;font-weight:400;">(Opsional)</span>
                                    </label>
                                    <div style="position:relative;">
                                        <span style="position:absolute;left:14px;top:50%;transform:translateY(-50%);font-size:13px;color:#94a3b8;font-weight:600;">Rp</span>
                                        <input
                                            :value="formattedHargaKemasan"
                                            @input="onHargaKemasanInput"
                                            type="text"
                                            placeholder="Contoh: 120.000"
                                            style="width:100%;padding:10px 14px 10px 42px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                                        />
                                    </div>
                                    <p v-if="form.isi_per_kemasan > 1 && form.harga_satuan_perolehan" style="font-size:11px;color:#059669;margin-top:4px;font-weight:600;">
                                        Setara: {{ formatRupiah(form.harga_satuan_perolehan) }} / {{ form.satuan }}
                                    </p>
                                    <p v-if="form.errors.harga_kemasan" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.harga_kemasan }}</p>
                                </div>
                            </template>
                            <template v-else>
                                <!-- Harga Satuan Modal -->
                                <div>
                                    <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">Harga Satuan Perolehan</label>
                                    <div style="position:relative;">
                                        <span style="position:absolute;left:14px;top:50%;transform:translateY(-50%);font-size:13px;color:#94a3b8;font-weight:600;">Rp</span>
                                        <input
                                            :value="formattedHargaSatuan"
                                            @input="onHargaInput"
                                            type="text"
                                            placeholder="0"
                                            style="width:100%;padding:10px 14px 10px 42px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                                        />
                                    </div>
                                    <p v-if="form.errors.harga_satuan_perolehan" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.harga_satuan_perolehan }}</p>
                                </div>
                            </template>

                            <!-- Nilai Perolehan Total -->
                            <div>
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">
                                    {{ isHabisPakai ? 'Total Nilai Persediaan' : 'Nilai Perolehan Total' }}
                                </label>
                                <div class="flex items-center justify-between px-3.5 py-2.5 rounded-[10px] bg-slate-50 border border-slate-200/90 min-h-[42px] select-none">
                                    <span class="text-[13px] font-bold text-emerald-700 tracking-tight">
                                        {{ formatRupiah(form.nilai_perolehan) }}
                                    </span>
                                    <Calculator class="w-4 h-4 text-slate-400 shrink-0" />
                                </div>
                                <p class="text-[11px] text-slate-400 mt-1 mb-0">
                                    {{ isHabisPakai ? (form.harga_kemasan ? `Dihitung dari: ${form.jumlah_kemasan} ${form.satuan_kemasan} × ${formatRupiah(form.harga_kemasan)}` : `Dihitung dari: ${form.jumlah} ${form.satuan} × ${formatRupiah(form.harga_satuan_perolehan)}`) : `Dihitung dari: Harga Satuan × ${form.jumlah} ${form.satuan}` }}
                                </p>
                            </div>

                            <!-- BA (Modal only) -->
                            <div v-if="!isHabisPakai">
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">Nomor Berita Acara (BA)</label>
                                <input
                                    v-model="form.ba"
                                    type="text"
                                    placeholder="Contoh: BA/01/BOS/2025"
                                    style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                                />
                                <p v-if="form.errors.ba" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.ba }}</p>
                            </div>

                            <!-- Keterangan -->
                            <div style="grid-column:1/-1;">
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">{{ isHabisPakai ? 'Catatan Pengadaan / Pembelian' : 'Keterangan Perolehan' }}</label>
                                <textarea
                                    v-model="form.keterangan"
                                    rows="2"
                                    :placeholder="isHabisPakai ? 'Contoh: Pengadaan persediaan ATK semester ganjil untuk operasional sekolah' : 'Contoh: Pembelian Mesin Bor Tangan Maktec 16mm_Dana BOS Tw1_SMKN 1 Gtlo Thn 2025'"
                                    style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;resize:vertical;font-family:inherit;box-sizing:border-box;"
                                ></textarea>
                                <p v-if="form.errors.keterangan" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.keterangan }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- 3. PENYIMPANAN / PENEMPATAN -->
                    <div style="background:#fff;border-radius:16px;border:1px solid #e8ecf0;padding:24px;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                        <div style="display:flex;align-items:center;gap:10px;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid #f1f5f9;">
                            <div style="width:36px;height:36px;border-radius:10px;background:#fef6f0;display:flex;align-items:center;justify-content:center;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="#ef6905" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            </div>
                            <div>
                                <h3 style="font-size:15px;font-weight:700;color:#0f172a;margin:0;">{{ isHabisPakai ? 'Penyimpanan & Pengendalian Stok' : 'Penempatan, Fisik & Dokumentasi' }}</h3>
                                <p style="font-size:12px;color:#94a3b8;margin:0;">{{ isHabisPakai ? 'Lokasi gudang penyimpanan, batas restok minimum, kedaluwarsa, dan foto kemasan/nota' : 'Ruangan lokasi, penanggung jawab, cek fisik lapangan, dan upload berkas' }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2" style="gap:16px;">
                            <!-- Program Keahlian -->
                            <div v-if="$page.props.auth.user.role !== 'kaprog'">
                                <div style="display:flex;align-items:center;height:24px;margin-bottom:6px;">
                                    <label style="font-size:12px;font-weight:700;color:#374151;margin:0;">Program Keahlian</label>
                                </div>
                                <SearchableSelect
                                    v-model="form.program_keahlian_id"
                                    :options="programKeahliansProp"
                                    label-key="nama_program_keahlian"
                                    value-key="id"
                                    placeholder="Pilih atau cari program keahlian..."
                                    search-placeholder="Ketik nama program keahlian..."
                                    :error="form.errors.program_keahlian_id"
                                />
                                <p v-if="form.errors.program_keahlian_id" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.program_keahlian_id }}</p>
                            </div>

                            <!-- Ruangan / Gudang -->
                            <div>
                                <div style="display:flex;align-items:center;justify-content:space-between;height:24px;margin-bottom:6px;">
                                    <label style="font-size:12px;font-weight:700;color:#374151;margin:0;">
                                        {{ isHabisPakai ? 'Lokasi Gudang / Ruang Simpan' : 'Lokasi / Ruangan' }}
                                    </label>
                                    <div style="display:inline-flex;background:#f1f5f9;padding:2px;border-radius:6px;gap:2px;">
                                        <button
                                            type="button"
                                            @click="setRuanganMode(false)"
                                            :style="`padding:2px 8px;border-radius:4px;font-size:11px;font-weight:600;border:none;cursor:pointer;transition:all 0.15s;${!isManualRuangan ? 'background:#fff;color:#0f172a;box-shadow:0 1px 2px rgba(0,0,0,0.06);' : 'background:transparent;color:#64748b;'}`"
                                        >
                                            Pilih dari Daftar
                                        </button>
                                        <button
                                            type="button"
                                            @click="setRuanganMode(true)"
                                            :style="`padding:2px 8px;border-radius:4px;font-size:11px;font-weight:600;border:none;cursor:pointer;transition:all 0.15s;${isManualRuangan ? 'background:#fff;color:#0f172a;box-shadow:0 1px 2px rgba(0,0,0,0.06);' : 'background:transparent;color:#64748b;'}`"
                                        >
                                            Ketik Manual
                                        </button>
                                    </div>
                                </div>

                                <!-- Mode Dropdown -->
                                <div v-if="!isManualRuangan">
                                    <SearchableSelect
                                        v-model="form.ruangan_id"
                                        :options="ruangansProp"
                                        label-key="nama_ruangan"
                                        value-key="id"
                                        :placeholder="isHabisPakai ? 'Pilih atau cari gudang...' : 'Pilih atau cari ruangan...'"
                                        search-placeholder="Ketik nama ruangan/gudang..."
                                        :allow-custom="true"
                                        :error="form.errors.ruangan_id"
                                    />
                                </div>

                                <!-- Mode Input Manual -->
                                <div v-else>
                                    <input
                                        v-model="form.nama_ruangan_manual"
                                        type="text"
                                        :placeholder="isHabisPakai ? 'Contoh: Gudang B-02 / Lemari Arsip' : 'Contoh: Lab Komputer Baru / Ruang Praktik'"
                                        style="width:100%;height:42px;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;background:#fff;"
                                    />
                                </div>

                                <p v-if="form.errors.ruangan_id || form.errors.nama_ruangan_manual" style="font-size:11px;color:#f43f5e;margin-top:4px;">
                                    {{ form.errors.ruangan_id || form.errors.nama_ruangan_manual }}
                                </p>
                            </div>

                            <!-- Batas Stok Minimum (Khusus Habis Pakai) -->
                            <div v-if="isHabisPakai">
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">
                                    Batas Stok Minimum <span style="font-size:11px;font-weight:400;color:#94a3b8;">(Reorder Point)</span>
                                </label>
                                <input
                                    v-model.number="form.batas_stok_minimum"
                                    type="number"
                                    min="0"
                                    placeholder="Contoh: 10 (Alert saat stok menipis)"
                                    style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                                />
                            </div>

                            <!-- Tanggal Kedaluwarsa (Khusus Habis Pakai) -->
                            <div v-if="isHabisPakai">
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">
                                    Tanggal Kedaluwarsa <span style="font-size:11px;font-weight:400;color:#94a3b8;">(Expired Date - Opsional)</span>
                                </label>
                                <input
                                    v-model="form.tanggal_kadaluarsa"
                                    type="date"
                                    style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                                />
                            </div>

                            <!-- Penanggung Jawab (Modal only) -->
                            <div v-if="!isHabisPakai">
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">Penanggung Jawab <span style="color:#94a3b8;font-weight:400;">(Pilih Guru atau Ketik Bebas)</span></label>
                                <SearchableSelect
                                    v-model="form.penanggung_jawab"
                                    :options="gurusProp"
                                    label-key="nama"
                                    value-key="nama"
                                    placeholder="Pilih atau cari dari data guru..."
                                    search-placeholder="Ketik nama guru penanggung jawab..."
                                    :allow-custom="true"
                                    :error="form.errors.penanggung_jawab"
                                />
                                <p v-if="form.errors.penanggung_jawab" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.penanggung_jawab }}</p>
                            </div>

                            <!-- Kondisi Barang (Modal only) -->
                            <div v-if="!isHabisPakai">
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">Kondisi Barang <span style="color:#f43f5e;">*</span></label>
                                <select
                                    v-model="form.kondisi_barang"
                                    style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;background:#fff;box-sizing:border-box;cursor:pointer;"
                                >
                                    <option v-for="k in kondisiList" :key="k" :value="k">{{ k }}</option>
                                </select>
                                <p v-if="form.errors.kondisi_barang" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.kondisi_barang }}</p>
                            </div>

                            <!-- Catatan Lapangan (Modal only) -->
                            <div v-if="!isHabisPakai">
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">Catatan Lapangan <span style="color:#94a3b8;font-weight:400;">(Hasil Pengecekan Fisik)</span></label>
                                <input
                                    v-model="form.catatan_lapangan"
                                    type="text"
                                    placeholder="Contoh: Ada / Siap Pakai / Perlu Perbaikan Kabel"
                                    style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e8ecf0;font-size:13px;color:#0f172a;outline:none;box-sizing:border-box;"
                                />
                                <p v-if="form.errors.catatan_lapangan" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.catatan_lapangan }}</p>
                            </div>

                            <!-- Upload Dokumentasi Foto -->
                            <div style="grid-column:1/-1;">
                                <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">
                                    {{ isHabisPakai ? 'Foto Barang' : 'Foto Aset' }}
                                    <span style="color:#94a3b8;font-weight:400;">
                                        (Khusus Berkas Gambar: JPG, JPEG, PNG, WebP)
                                    </span>
                                </label>
                                
                                <div style="display:flex;align-items:center;gap:14px;border:1.5px dashed #cbd5e1;padding:16px;border-radius:12px;background:#f8fafc;">
                                    <input
                                        type="file"
                                        id="fileInput"
                                        accept="image/png, image/jpeg, image/jpg, image/webp"
                                        @change="handleFileChange"
                                        style="display:none;"
                                    />
                                    <label for="fileInput" style="padding:9px 16px;background:#fff;border:1.5px solid #e8ecf0;border-radius:10px;font-size:13px;font-weight:600;color:#499a13;cursor:pointer;display:inline-flex;align-items:center;gap:6px;white-space:nowrap;box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                                        Pilih Foto
                                    </label>
                                    
                                    <button type="button" @click="openWebcam" style="padding:9px 16px;background:#f3fbee;border:1.5px solid #dcfce7;border-radius:10px;font-size:13px;font-weight:600;color:#16a34a;cursor:pointer;display:inline-flex;align-items:center;gap:6px;white-space:nowrap;box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        Buka Kamera
                                    </button>

                                    <div v-if="isCompressing" style="display:flex;align-items:center;gap:10px;flex:1;padding:4px 8px;background:#f0fdf4;border-radius:8px;">
                                        <svg style="animation: spin 1s linear infinite;width:18px;height:18px;color:#16a34a;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                        <div>
                                            <p style="font-size:12px;font-weight:700;color:#16a34a;margin:0;">Mengompresi foto otomatis...</p>
                                            <span style="font-size:11px;color:#64748b;">Menyesuaikan ukuran ke ~200 KB</span>
                                        </div>
                                    </div>
                                    <div v-else-if="fileName" style="display:flex;align-items:center;gap:8px;flex:1;">
                                        <div v-if="isImage && filePreview" style="width:40px;height:40px;border-radius:8px;overflow:hidden;border:1px solid #e8ecf0;flex-shrink:0;">
                                            <img :src="filePreview" alt="Preview" style="width:100%;height:100%;object-fit:cover;" />
                                        </div>
                                        <div style="flex:1;overflow:hidden;">
                                            <p style="font-size:13px;font-weight:600;color:#0f172a;margin:0;text-overflow:ellipsis;overflow:hidden;white-space:nowrap;">{{ fileName }}</p>
                                            <span style="font-size:11px;color:#16a34a;font-weight:600;">Foto berhasil dikompres (~200 KB) & siap diunggah</span>
                                        </div>
                                        <button type="button" @click="removeFile" style="background:none;border:none;color:#ef4444;cursor:pointer;padding:4px;" title="Hapus file">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    </div>
                                    <div v-else style="font-size:12px;color:#94a3b8;">
                                        Belum ada foto dipilih (foto otomatis dikompres ke ~200 KB)
                                    </div>
                                </div>
                                <p v-if="form.errors.dokumentasi" style="font-size:11px;color:#f43f5e;margin-top:4px;">{{ form.errors.dokumentasi }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Footer Aksi (Clean & Terpadu Sesuai Standar SI MALEO) -->
                    <div class="p-4 sm:p-5 bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-[#1f293d] shadow-xs flex items-center justify-between gap-4 flex-wrap transition-colors">
                        <div class="flex items-center gap-2.5 text-xs text-slate-500 dark:text-slate-400">
                            <div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-100 dark:border-emerald-800/40 flex items-center justify-center shrink-0">
                                <Info class="w-4 h-4 text-[#499a13]" />
                            </div>
                            <span>{{ isHabisPakai ? 'Barang persediaan akan otomatis dicatat ke buku stok.' : 'Kode Aset & QR Code akan otomatis di-generate oleh sistem saat disimpan.' }}</span>
                        </div>
                        <div class="flex items-center gap-3 ml-auto">
                            <Link :href="isHabisPakai ? '/inventaris/habis-pakai' : '/inventaris/modal'"
                                class="px-5 py-2.5 rounded-xl border border-slate-200 dark:border-[#1f293d] bg-white dark:bg-[#162032] text-slate-700 dark:text-slate-300 text-xs font-bold hover:bg-slate-50 dark:hover:bg-[#1e293b] transition-colors no-underline">
                                Batal
                            </Link>
                            <button type="submit" :disabled="form.processing"
                                class="px-6 py-2.5 rounded-xl text-white text-xs font-bold shadow-md transition-colors cursor-pointer flex items-center gap-2 bg-[#499a13] hover:bg-[#3d8210] shadow-emerald-900/10 disabled:opacity-50">
                                <Save class="w-3.5 h-3.5" v-if="!form.processing" />
                                <span>{{ form.processing ? 'Menyimpan...' : (isHabisPakai ? 'Simpan Barang Habis Pakai' : 'Simpan Aset KIB') }}</span>
                            </button>
                        </div>
                    </div>

            </form>

        </div>

    </AuthenticatedLayout>

    <!-- Webcam Modal -->
    <Teleport to="body">
        <div v-if="showWebcam" style="position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(15, 23, 42, 0.6);backdrop-filter:blur(6px);z-index:9999;display:flex;align-items:center;justify-content:center;flex-direction:column;padding:24px;box-sizing:border-box;animation: fadeIn 0.2s ease-out;">
            <div style="background:#fff;padding:24px;border-radius:20px;max-width:100%;width:540px;display:flex;flex-direction:column;align-items:center;box-shadow:0 25px 50px -12px rgba(0,0,0,0.25);animation: slideUp 0.3s cubic-bezier(0.16, 1, 0.3, 1);">
                <div style="width:100%;display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid #f1f5f9;">
                    <div style="display:flex;align-items:center;gap:12px;">
                        <div style="width:40px;height:40px;border-radius:12px;background:#f3fbee;display:flex;align-items:center;justify-content:center;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="#499a13" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        </div>
                        <div>
                            <h3 style="margin:0 0 2px;font-size:16px;font-weight:700;color:#0f172a;">Ambil Foto Aset</h3>
                            <p style="margin:0;font-size:12px;color:#64748b;">Arahkan kamera ke aset dan tekan ambil gambar</p>
                        </div>
                    </div>
                    <button @click="closeWebcam" style="background:#f8fafc;border:1px solid #e2e8f0;width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;cursor:pointer;color:#64748b;transition:all 0.2s;" onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background='#f8fafc'">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                
                <div style="width:100%;position:relative;background:#0f172a;border-radius:16px;overflow:hidden;box-shadow:inset 0 0 0 1px rgba(255,255,255,0.1);">
                    <video ref="videoRef" autoplay playsinline style="width:100%;display:block;aspect-ratio:4/3;object-fit:cover;"></video>
                    
                    <!-- Guide Overlay -->
                    <div style="position:absolute;inset:0;pointer-events:none;border:2px solid rgba(255,255,255,0.2);margin:24px;border-radius:12px;display:flex;align-items:center;justify-content:center;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" fill="none" viewBox="0 0 24 24" stroke="rgba(255,255,255,0.5)" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    </div>
                </div>

                <div style="margin-top:24px;display:flex;gap:12px;width:100%;">
                    <button @click="closeWebcam" style="flex:1;padding:12px 16px;border:1.5px solid #e2e8f0;background:#fff;border-radius:12px;font-size:14px;font-weight:600;color:#475569;cursor:pointer;transition:all 0.2s;" onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='#fff'">
                        Batal
                    </button>
                    <button @click="captureWebcam" style="flex:2;padding:12px 16px;background:#499a13;color:#fff;border:none;border-radius:12px;font-size:14px;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px;box-shadow:0 4px 12px rgba(73,154,19,0.25);transition:all 0.2s;" onmouseover="this.style.transform='translateY(-1px)';this.style.boxShadow='0 6px 16px rgba(73,154,19,0.3)'" onmouseout="this.style.transform='none';this.style.boxShadow='0 4px 12px rgba(73,154,19,0.25)'">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        Ambil Gambar Sekarang
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>

<style scoped>
@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}
@keyframes slideUp {
    0% { opacity: 0; transform: translateY(20px) scale(0.98); }
    100% { opacity: 1; transform: translateY(0) scale(1); }
}
@keyframes fadeIn {
    0% { opacity: 0; }
    100% { opacity: 1; }
}
</style>
