// Navbar: tombol hamburger membuka dan menutup menu di ponsel.
document.addEventListener('click', (e) => {
    const toggle = e.target.closest('[data-nav-toggle]');
    if (!toggle) return;

    const menu = document.getElementById(toggle.getAttribute('aria-controls'));
    if (!menu) return;

    menu.classList.toggle('hidden');
    menu.classList.toggle('flex');
    toggle.setAttribute('aria-expanded', String(!menu.classList.contains('hidden')));
});

// Galeri: klik thumbnail mengganti foto utama.
document.addEventListener('click', (e) => {
    const thumb = e.target.closest('[data-galeri-thumb]');
    if (!thumb) return;

    const utama = document.getElementById('foto-utama');
    if (!utama) return;

    utama.src = thumb.dataset.src;
    utama.alt = thumb.dataset.alt ?? utama.alt;
});

// Pengatur jumlah: tombol - dan +. Input dengan atribut data-auto-submit mengirim form otomatis.
document.addEventListener('click', (e) => {
    const tombol = e.target.closest('[data-stepper]');
    if (!tombol) return;

    const input = tombol.closest('[data-stepper-group]')?.querySelector('input[type="number"]');
    if (!input) return;

    const min = Number(input.min || 1);
    const maks = Number(input.max || 99);
    const baru = Math.min(maks, Math.max(min, Number(input.value || min) + Number(tombol.dataset.stepper)));

    if (baru === Number(input.value)) return;

    input.value = baru;

    if (input.hasAttribute('data-auto-submit')) {
        input.form?.requestSubmit();
    }
});

// Form dengan atribut data-kirim-sekali: tombol kirim dinonaktifkan setelah diklik (cegah klik ganda).
document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-kirim-sekali')) return;

    form.querySelectorAll('button[type="submit"]').forEach((tombol) => {
        tombol.dataset.label = tombol.textContent;
        tombol.disabled = true;
        tombol.textContent = 'Memproses...';
    });
});

// Jika halaman dipulihkan lewat tombol Back, aktifkan lagi tombolnya.
window.addEventListener('pageshow', (e) => {
    if (!e.persisted) return;

    document.querySelectorAll('form[data-kirim-sekali] button[type="submit"]').forEach((tombol) => {
        tombol.disabled = false;
        if (tombol.dataset.label) tombol.textContent = tombol.dataset.label;
    });
});

// Form dengan atribut data-konfirmasi: minta persetujuan sebelum dikirim (misalnya menghapus data).
document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-konfirmasi')) return;

    if (!window.confirm(form.dataset.konfirmasi)) {
        e.preventDefault();
    }
});

// Form menu admin: petunjuk kalori dari makro (4/4/9) dan peringatan jika selisihnya besar.
function perbaruiPetunjukGizi(form) {
    const hint = form.querySelector('[data-gizi-hint]');
    if (!hint) return;

    const angka = (nama) => parseFloat(String(form.elements[nama]?.value ?? '').replace(',', '.')) || 0;

    const dariMakro = Math.round(angka('protein') * 4 + angka('karbohidrat') * 4 + angka('lemak') * 9);
    const kalori = angka('kalori');
    const toleransi = Number(form.dataset.toleransi || 15);

    if (dariMakro === 0) {
        hint.textContent = 'Isi protein, karbohidrat, dan lemak untuk memeriksa kalori.';
        hint.classList.remove('text-amber-700');
        hint.classList.add('text-slate-500');
        return;
    }

    const selisih = (Math.abs(kalori - dariMakro) / dariMakro) * 100;
    const menyimpang = kalori > 0 && selisih > toleransi;

    hint.textContent = `Hitungan dari makro: ${dariMakro} kkal`
        + (menyimpang ? ` (selisih ${Math.round(selisih)}%, periksa kembali)` : '');
    hint.classList.toggle('text-amber-700', menyimpang);
    hint.classList.toggle('text-slate-500', !menyimpang);
}

document.addEventListener('input', (e) => {
    const form = e.target.closest?.('form[data-form-gizi]');
    if (form) perbaruiPetunjukGizi(form);
});

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[data-form-gizi]').forEach(perbaruiPetunjukGizi);
});