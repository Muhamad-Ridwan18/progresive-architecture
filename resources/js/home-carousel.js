/**
 * Carousel Home: deretan slide scroll-snap penuh lebar. Tanpa JavaScript tetap dapat digeser (swipe/scroll).
 * Dengan JavaScript: tombol sebelumnya/berikutnya, titik penanda, putar otomatis (berhenti saat disorot/difokus
 * atau bila pengguna memilih reduced motion), dan panah keyboard.
 */
const root = document.querySelector('[data-carousel]');

if (root) {
    const track = root.querySelector('[data-carousel-track]');
    const slides = Array.from(root.querySelectorAll('[data-carousel-slide]'));
    const dots = Array.from(root.querySelectorAll('[data-carousel-dot]'));
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const INTERVAL = 6000;
    let timer = null;
    let paused = false;

    const current = () => Math.round(track.scrollLeft / track.clientWidth);

    const goTo = (index) => {
        const next = (index + slides.length) % slides.length;

        track.scrollTo({ left: next * track.clientWidth, behavior: reducedMotion.matches ? 'auto' : 'smooth' });
    };

    const sync = () => {
        const index = current();

        dots.forEach((dot, i) => {
            dot.setAttribute('aria-current', i === index ? 'true' : 'false');
        });
        slides.forEach((slide, i) => {
            slide.setAttribute('aria-hidden', i === index ? 'false' : 'true');
            slide.querySelectorAll('a').forEach((link) => (link.tabIndex = i === index ? 0 : -1));
        });
    };

    const stop = () => {
        window.clearInterval(timer);
        timer = null;
    };

    const start = () => {
        stop();

        if (slides.length > 1 && !paused && !reducedMotion.matches && !document.hidden) {
            timer = window.setInterval(() => goTo(current() + 1), INTERVAL);
        }
    };

    root.querySelector('[data-carousel-prev]')?.addEventListener('click', () => goTo(current() - 1));
    root.querySelector('[data-carousel-next]')?.addEventListener('click', () => goTo(current() + 1));
    dots.forEach((dot, i) => dot.addEventListener('click', () => goTo(i)));

    let ticking = false;

    track.addEventListener(
        'scroll',
        () => {
            if (!ticking) {
                ticking = true;
                window.requestAnimationFrame(() => {
                    ticking = false;
                    sync();
                });
            }
        },
        { passive: true },
    );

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
    root.addEventListener('focusin', () => pause(true));
    root.addEventListener('focusout', () => pause(false));
    document.addEventListener('visibilitychange', start);
    window.addEventListener('resize', () => track.scrollTo({ left: current() * track.clientWidth, behavior: 'auto' }));

    root.dataset.ready = 'true';
    sync();
    start();
}
