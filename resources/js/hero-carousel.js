/**
 * Carousel cover proyek di bagian atas halaman About (homepage). Deretan foto scroll-snap penuh lebar yang tetap
 * dapat digeser tanpa JavaScript; dengan JavaScript ada panah, titik penanda, putar otomatis (berhenti saat disorot atau difokus keyboard;
 * bila pengguna memilih reduced motion, foto berganti tanpa animasi geser), dan panah keyboard.
 */
const root = document.querySelector('[data-carousel]');

if (root) {
    const track = root.querySelector('[data-carousel-track]');
    const count = track.children.length;
    const dots = Array.from(root.querySelectorAll('[data-carousel-dot]'));
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    // Jeda putar otomatis (detik) dari pengaturan di admin; bawaan 3 detik.
    const INTERVAL = (Number(root.dataset.interval) > 0 ? Number(root.dataset.interval) : 3) * 1000;
    let timer = null;
    let paused = false;

    const current = () => Math.round(track.scrollLeft / track.clientWidth);

    const goTo = (index) => {
        track.scrollTo({ left: ((index + count) % count) * track.clientWidth, behavior: reducedMotion.matches ? 'auto' : 'smooth' });
    };

    const stop = () => {
        window.clearInterval(timer);
        timer = null;
    };

    const start = () => {
        stop();

        if (count > 1 && !paused && !document.hidden) {
            timer = window.setInterval(() => goTo(current() + 1), INTERVAL);
        }
    };

    dots.forEach((dot, i) => dot.addEventListener('click', () => goTo(i)));

    // Penanda: semua foto punya satu, tetapi hanya VISIBLE_DOTS yang tampil, menggeser mengikuti foto aktif.
    const VISIBLE_DOTS = 5;

    const syncDots = () => {
        const index = current();
        const start = Math.min(Math.max(index - Math.floor(VISIBLE_DOTS / 2), 0), Math.max(dots.length - VISIBLE_DOTS, 0));

        dots.forEach((dot, i) => {
            dot.setAttribute('aria-current', i === index ? 'true' : 'false');
            dot.classList.toggle('hidden', i < start || i >= start + VISIBLE_DOTS);
        });
    };

    let ticking = false;

    track.addEventListener(
        'scroll',
        () => {
            if (!ticking) {
                ticking = true;
                window.requestAnimationFrame(() => {
                    ticking = false;
                    syncDots();
                });
            }
        },
        { passive: true },
    );

    root.querySelector('[data-carousel-prev]')?.addEventListener('click', () => goTo(current() - 1));
    root.querySelector('[data-carousel-next]')?.addEventListener('click', () => goTo(current() + 1));

    root.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft') {
            goTo(current() - 1);
        } else if (event.key === 'ArrowRight') {
            goTo(current() + 1);
        }
    });

    const pause = (value) => {
        paused = value;
        start();
    };

    root.addEventListener('mouseenter', () => pause(true));
    root.addEventListener('mouseleave', () => pause(false));
    // Hanya fokus keyboard yang menghentikan putar otomatis; fokus akibat klik panah tidak boleh menghentikannya selamanya.
    root.addEventListener('focusin', (event) => pause(event.target.matches(':focus-visible')));
    root.addEventListener('focusout', () => pause(false));
    // Setelah pengguna menggeser sendiri, mulai hitung ulang dari sana.
    track.addEventListener('pointerdown', () => pause(true));
    track.addEventListener('pointerup', () => pause(false));
    track.addEventListener('pointercancel', () => pause(false));
    document.addEventListener('visibilitychange', start);
    window.addEventListener('resize', () => track.scrollTo({ left: current() * track.clientWidth, behavior: 'auto' }));

    start();
}
