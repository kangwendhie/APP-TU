'use strict';
const $$ = (s, r = document) => [...r.querySelectorAll(s)];

// Menu pada layar kecil
const tombolMenu = document.getElementById('buka-menu');
tombolMenu?.addEventListener('click', () => {
    const buka = document.getElementById('menu').classList.toggle('buka');
    tombolMenu.setAttribute('aria-expanded', buka);
});

// Konfirmasi: atribut pada form, atau pada tombol yang memiliki formaction sendiri
document.addEventListener('submit', (ev) => {
    const pesan = ev.submitter?.dataset.konfirmasi ?? ev.target.dataset.konfirmasi;
    if (pesan && !confirm(pesan)) {
        ev.preventDefault();
        return;
    }
    if (ev.target.method !== 'post') return;
    // Cegah kirim ganda. Unduhan tidak memuat ulang halaman, jadi tombol dibuka kembali.
    if (ev.target.dataset.terkirim) {
        ev.preventDefault();
        return;
    }
    ev.target.dataset.terkirim = '1';
    setTimeout(() => delete ev.target.dataset.terkirim, 3000);
});

$$('[data-cetak]').forEach((b) => b.addEventListener('click', () => window.print()));
$$('[data-mundur]').forEach((b) => b.addEventListener('click', () => (history.length > 1 ? history.back() : window.close())));
$$('[data-semua]').forEach((b) => b.addEventListener('change', () => {
    $$(`input[name="${b.dataset.semua}"]`).forEach((c) => { c.checked = b.checked; });
}));

// Kotak pencarian: teks pilihan diterjemahkan ke id pada input tersembunyi
$$('[data-cari]').forEach((kotak) => {
    const nilai = kotak.nextElementSibling;
    const peta = new Map($$('option', kotak.list).map((o) => [o.value, o.dataset.id]));
    const cocokkan = () => {
        nilai.value = peta.get(kotak.value.trim()) ?? '';
        kotak.setCustomValidity(kotak.value.trim() && !nilai.value ? 'Pilih salah satu dari daftar.' : '');
    };
    kotak.addEventListener('input', cocokkan);
});

// Nominal rupiah dengan titik ribuan
const angka = (v) => Number(v.replace(/\D/g, '')) || 0;
const titik = (n) => n.toLocaleString('id-ID');
const hitungTotal = () => {
    const total = document.getElementById('total-bayar');
    if (!total) return;
    const jumlah = $$('input[name="pilih[]"]:checked').reduce((t, c) => t + angka(document.querySelector(`[name="jumlah[${c.value}]"]`).value), 0);
    total.textContent = `Rp ${titik(jumlah)}`;
};
$$('[data-uang]').forEach((i) => i.addEventListener('input', () => {
    i.value = i.value.replace(/\D/g, '') ? titik(angka(i.value)) : '';
    if (i.dataset.bayar !== undefined) i.closest('tr').querySelector('[type=checkbox]').checked = angka(i.value) > 0;
    hitungTotal();
}));
$$('input[name="pilih[]"]').forEach((c) => c.addEventListener('change', hitungTotal));
hitungTotal();

// Isian yang hanya muncul untuk pilihan tertentu (data-bila di dalam .kisi yang sama)
$$('[data-tampil]').forEach((s) => {
    const atur = () => {
        const o = s.selectedOptions[0];
        const grup = o?.dataset.grup ?? s.value;
        $$('[data-bila]', s.closest('.kisi')).forEach((el) => {
            const b = el.dataset.bila;
            const tampil = grup !== '' && (b.startsWith('!') ? grup !== b.slice(1) : grup === b);
            el.hidden = !tampil;
            $$('input, select', el).forEach((i) => { i.disabled = !tampil; if (i.type !== 'hidden') i.required = tampil; });
        });
        if (o?.dataset.grup === 'bulanan') {
            [['dari', o.dataset.awal], ['sampai', o.dataset.akhir]].forEach(([n, v]) => {
                const i = s.form.elements[n];
                i.min = o.dataset.awal; i.max = o.dataset.akhir; i.value = v;
            });
        }
    };
    s.addEventListener('change', atur);
    atur();
});

// Keterangan grafik saat disentuh, diarahkan, atau difokus
$$('[data-grafik]').forEach((g) => {
    const tip = g.querySelector('.tip');
    $$('[data-tip]', g).forEach((b) => {
        const buka = () => {
            const r = b.getBoundingClientRect(), i = g.getBoundingClientRect();
            tip.textContent = b.dataset.tip;
            tip.hidden = false;
            const setengah = tip.offsetWidth / 2;
            tip.style.left = `${Math.min(i.width - setengah, Math.max(setengah, r.left - i.left + r.width / 2))}px`;
        };
        const tutup = () => { tip.hidden = true; };
        b.addEventListener('pointerenter', buka); b.addEventListener('pointerleave', tutup);
        b.addEventListener('focus', buka); b.addEventListener('blur', tutup);
    });
});
