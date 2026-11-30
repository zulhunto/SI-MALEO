/**
 * Utility untuk kompresi gambar otomatis di browser (Client-Side).
 * Menggunakan HTML5 Canvas API untuk me-resize dimensi dan menyesuaikan kualitas JPEG
 * sehingga ukuran file mendekati / di bawah target (default ~200 KB).
 */

export async function compressImage(file, options = {}) {
    const {
        targetSizeKB = 200,      // Target ukuran file dalam KB (~200 KB)
        maxDimension = 1280,     // Resolusi maksimal (lebar / tinggi)
        minQuality = 0.3,        // Batas kualitas minimum agar foto tetap jernih
        maxQuality = 0.92,       // Kualitas awal maksimal
        outputType = 'image/jpeg'
    } = options;

    // Jika bukan file gambar (misal PDF atau berkas dokumen), kembalikan langsung tanpa dikompresi
    if (!file || !file.type || !file.type.startsWith('image/')) {
        return {
            file,
            preview: null,
            size: file ? file.size : 0,
            isImage: false,
            compressed: false
        };
    }

    const targetBytes = targetSizeKB * 1024;

    return new Promise((resolve, reject) => {
        const img = new Image();
        const objectUrl = URL.createObjectURL(file);

        img.onload = async () => {
            URL.revokeObjectURL(objectUrl);

            try {
                let currentMaxDim = maxDimension;
                let originalWidth = img.naturalWidth || img.width;
                let originalHeight = img.naturalHeight || img.height;

                // Fungsi bantuan untuk me-render ke canvas dengan dimensi tertentu
                const renderToCanvas = (maxDim) => {
                    let w = originalWidth;
                    let h = originalHeight;
                    if (w > maxDim || h > maxDim) {
                        const ratio = Math.min(maxDim / w, maxDim / h);
                        w = Math.round(w * ratio);
                        h = Math.round(h * ratio);
                    }
                    const canvas = document.createElement('canvas');
                    canvas.width = Math.max(1, w);
                    canvas.height = Math.max(1, h);
                    const ctx = canvas.getContext('2d');
                    // Mengisi background putih untuk menghindari transparansi hitam pada JPEG
                    ctx.fillStyle = '#FFFFFF';
                    ctx.fillRect(0, 0, canvas.width, canvas.height);
                    ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                    return canvas;
                };

                let canvas = renderToCanvas(currentMaxDim);

                const getBlobAtQuality = (targetCanvas, q) => {
                    return new Promise((res) => {
                        targetCanvas.toBlob(res, outputType, q);
                    });
                };

                // Iterasi pencarian kualitas optimal agar ukuran mendekati target (~200KB)
                let low = minQuality;
                let high = maxQuality;
                let bestBlob = null;
                let bestDiff = Infinity;

                // Cek kualitas awal 0.82
                let blob = await getBlobAtQuality(canvas, 0.82);
                if (blob) {
                    bestBlob = blob;
                    bestDiff = Math.abs(blob.size - targetBytes);
                }

                // Jika sudah di bawah target dan ukurannya bagus (> 100KB), atau mendekati target
                if (blob && blob.size <= targetBytes && blob.size >= targetBytes * 0.65) {
                    // Ukuran sudah pas di kisaran 130KB - 200KB
                    bestBlob = blob;
                } else {
                    // Lakukan pencarian biner / stepwise untuk kualitas (maksimal 6 langkah)
                    for (let step = 0; step < 6; step++) {
                        const midQuality = (low + high) / 2;
                        const testBlob = await getBlobAtQuality(canvas, midQuality);
                        if (!testBlob) break;

                        if (Math.abs(testBlob.size - targetBytes) < bestDiff) {
                            bestBlob = testBlob;
                            bestDiff = Math.abs(testBlob.size - targetBytes);
                        }

                        if (testBlob.size > targetBytes) {
                            // Masih terlalu besar, kurangi kualitas
                            high = midQuality;
                        } else {
                            // Di bawah target, coba naikkan kualitas untuk kejernihan maksimal
                            low = midQuality;
                            bestBlob = testBlob;
                        }
                    }
                }

                // Jika setelah optimasi kualitas ukuran masih melebihi target secara signifikan (> targetBytes * 1.15)
                // perkecil dimensi canvas ke 1000px atau 800px lalu kompresi ulang
                if (bestBlob && bestBlob.size > targetBytes * 1.15 && currentMaxDim > 800) {
                    currentMaxDim = Math.round(currentMaxDim * 0.75); // e.g. 1280 -> 960
                    canvas = renderToCanvas(currentMaxDim);
                    const resizedBlob = await getBlobAtQuality(canvas, 0.75);
                    if (resizedBlob && resizedBlob.size < bestBlob.size) {
                        bestBlob = resizedBlob;
                    }
                }

                if (!bestBlob) {
                    return reject(new Error('Gagal mengompresi gambar.'));
                }

                // Buat File object baru dengan ekstensi .jpg
                const baseName = (file.name || 'foto').replace(/\.[^.]+$/, '');
                const fileName = `${baseName}.jpg`;
                const compressedFile = new File([bestBlob], fileName, {
                    type: outputType,
                    lastModified: Date.now()
                });

                const previewUrl = URL.createObjectURL(bestBlob);

                resolve({
                    file: compressedFile,
                    preview: previewUrl,
                    size: bestBlob.size,
                    isImage: true,
                    compressed: true
                });
            } catch (err) {
                reject(err);
            }
        };

        img.onerror = () => {
            URL.revokeObjectURL(objectUrl);
            reject(new Error('Gagal memuat gambar untuk proses kompresi.'));
        };

        img.src = objectUrl;
    });
}
