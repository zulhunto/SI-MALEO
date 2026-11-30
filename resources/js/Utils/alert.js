import Swal from 'sweetalert2';

/**
 * Tampilkan dialog konfirmasi seragam sesuai desain MALEO.
 * Selalu tepat 2 pilihan: Batal (kiri) dan Ya / Aksi (kanan).
 *
 * @param {Object} options
 * @param {string} options.title - Judul konfirmasi
 * @param {string} options.text - Deskripsi / pertanyaan konfirmasi
 * @param {string} [options.confirmText='Ya'] - Teks tombol konfirmasi (misal: 'Ya, Kirim Usulan')
 * @param {string} [options.cancelText='Batal'] - Teks tombol batal
 * @param {string} [options.icon='question'] - Icon ('question', 'warning', 'error', 'info', 'success')
 * @param {boolean} [options.isDanger=false] - Jika true, tombol konfirmasi berwarna merah rose/danger
 * @param {string|null} [options.confirmButtonColor=null] - Kustomisasi warna konfirmasi jika diperlukan
 * @returns {Promise<import('sweetalert2').SweetAlertResult>}
 */
export function showConfirm({
    title = 'Konfirmasi',
    text = 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
    confirmText = 'Ya',
    cancelText = 'Batal',
    icon = 'question',
    isDanger = false,
    confirmButtonColor = null,
}) {
    const defaultColor = isDanger ? '#ef4444' : '#499a13';

    return Swal.fire({
        title,
        text,
        icon,
        showCancelButton: true,
        showDenyButton: false, // Menjamin tidak ada tombol ke-3 ("No")
        confirmButtonColor: confirmButtonColor || defaultColor,
        confirmButtonText: confirmText,
        cancelButtonText: cancelText,
        reverseButtons: false,
        focusCancel: false,
    });
}

/**
 * Tampilkan dialog sukses standar MALEO
 */
export function showSuccess(title, text = '') {
    return Swal.fire({
        title,
        text,
        icon: 'success',
        showCancelButton: false,
        showDenyButton: false,
        confirmButtonColor: '#499a13',
        confirmButtonText: 'Selesai',
    });
}

/**
 * Tampilkan dialog error standar MALEO
 */
export function showError(title, text = '') {
    return Swal.fire({
        title,
        text,
        icon: 'error',
        showCancelButton: false,
        showDenyButton: false,
        confirmButtonColor: '#ef4444',
        confirmButtonText: 'Tutup',
    });
}
