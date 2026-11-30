// Lembar billing printer: cetak/PDF lewat dialog cetak browser, dan PNG yang dirender di browser
// dari lembar yang sama (DOM -> SVG foreignObject -> canvas). Tanpa library dan tanpa permintaan jaringan.
(() => {
    const sheet = document.getElementById('billing-sheet');
    if (!sheet) return;

    const stage = document.querySelector('[data-bs-stage]');
    const fit = document.querySelector('[data-bs-fit]');
    const msg = document.querySelector('[data-bs-msg]');
    const printBtn = document.querySelector('[data-bs-print]');
    const pngBtn = document.querySelector('[data-bs-png]');
    const shareBtn = document.querySelector('[data-bs-share]');
    const filename = (sheet.dataset.filename || 'billing') + '.png';
    const SHEET_WIDTH = 720;

    const say = (text) => { if (msg) msg.textContent = text; };

    // Di layar sempit lembar diperkecil agar muat, tanpa mengubah tata letaknya (PNG tetap berukuran penuh).
    const fitToScreen = () => {
        if (!stage || !fit) return;
        const k = Math.min(1, stage.clientWidth / SHEET_WIDTH);
        fit.style.transform = k < 1 ? 'scale(' + k + ')' : '';
        stage.style.height = Math.ceil(sheet.offsetHeight * k) + 'px';
    };
    fitToScreen();
    window.addEventListener('resize', fitToScreen);

    // ---- PDF: dialog cetak browser (teknisi memilih "Simpan sebagai PDF") ----
    const openPrint = () => window.print();
    printBtn?.addEventListener('click', openPrint);

    // ---- PNG ----
    const escapeXml = (text) => text.replace(/&/g, '&amp;').replace(/</g, '&lt;');

    const renderPng = async () => {
        const width = sheet.offsetWidth;
        const height = sheet.offsetHeight;
        const css = escapeXml(document.getElementById('bs-css')?.textContent || '');
        const markup = new XMLSerializer().serializeToString(sheet.cloneNode(true));
        const svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' + width + '" height="' + height + '">'
            + '<foreignObject width="100%" height="100%"><div xmlns="http://www.w3.org/1999/xhtml">'
            + '<style>' + css + '</style>' + markup + '</div></foreignObject></svg>';

        const image = new Image();
        image.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg);
        await image.decode();

        const scale = Math.min(3, Math.max(2, window.devicePixelRatio || 1));
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(width * scale);
        canvas.height = Math.round(height * scale);
        const ctx = canvas.getContext('2d');
        ctx.scale(scale, scale);
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, width, height);
        ctx.drawImage(image, 0, 0, width, height);

        return new Promise((resolve, reject) => {
            try {
                canvas.toBlob((blob) => (blob ? resolve(blob) : reject(new Error('toBlob kosong'))), 'image/png');
            } catch (error) {
                reject(error);
            }
        });
    };

    // Dirender sekali di awal dan disimpan, supaya tombol unduh/bagikan langsung bekerja
    // (Web Share butuh dipanggil segera setelah ketukan pengguna).
    let blobPromise = null;
    const getBlob = () => {
        blobPromise = blobPromise || renderPng();
        return blobPromise;
    };

    const download = async () => {
        const blob = await getBlob();
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        link.remove();
        setTimeout(() => URL.revokeObjectURL(url), 10000);
    };

    pngBtn?.addEventListener('click', async () => {
        try {
            await download();
            say('Gambar PNG diunduh: ' + filename);
        } catch (_) {
            say('Gambar tidak bisa dibuat di browser ini. Gunakan Cetak / simpan PDF atau tangkapan layar.');
        }
    });

    shareBtn?.addEventListener('click', async () => {
        try {
            const file = new File([await getBlob()], filename, { type: 'image/png' });
            await navigator.share({ files: [file], title: sheet.dataset.filename || 'Billing printer' });
        } catch (error) {
            if (error && error.name !== 'AbortError') say('Gagal membuka menu bagikan. Unduh PNG lalu kirim dari galeri.');
        }
    });

    const start = async () => {
        let ready = false;
        try {
            const blob = await getBlob();
            ready = true;
            if (pngBtn) pngBtn.disabled = false;
            const probe = new File([blob], filename, { type: 'image/png' });
            if (shareBtn && navigator.canShare && navigator.canShare({ files: [probe] })) shareBtn.hidden = false;
        } catch (_) {
            if (pngBtn) pngBtn.disabled = true;
            say('Gambar PNG tidak bisa dibuat di browser ini. Gunakan Cetak / simpan PDF.');
        }

        // Tautan dari halaman detail: ?aksi=pdf membuka dialog cetak, ?aksi=png langsung mengunduh.
        if (window.BILLING_AUTO === 'pdf') {
            openPrint();
        } else if (window.BILLING_AUTO === 'png' && ready) {
            pngBtn?.click();
        }
    };

    window.addEventListener('load', start);
})();