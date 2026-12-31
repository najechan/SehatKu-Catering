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