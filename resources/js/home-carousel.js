/**
 * Carousel foto per proyek di Home. Deretan foto scroll-snap penuh lebar yang tetap dapat digeser tanpa JavaScript;
 * dengan JavaScript ada tombol sebelumnya/berikutnya, titik penanda, dan panah keyboard. Memakai delegasi event
 * agar carousel dari fragmen infinite scroll langsung berfungsi tanpa inisialisasi ulang.
 */
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

const indexOf = (track) => Math.round(track.scrollLeft / track.clientWidth);

function goTo(carousel, index) {
    const track = carousel.querySelector('[data-carousel-track]');
    const count = track.children.length;
    const next = (index + count) % count;

    track.scrollTo({ left: next * track.clientWidth, behavior: reducedMotion.matches ? 'auto' : 'smooth' });
}

document.addEventListener('click', (event) => {
    const control = event.target.closest('[data-carousel-prev], [data-carousel-next], [data-carousel-dot]');
    const carousel = control?.closest('[data-carousel]');

    if (!carousel) {
        return;
    }

    const current = indexOf(carousel.querySelector('[data-carousel-track]'));

    if (control.hasAttribute('data-carousel-prev')) {
        goTo(carousel, current - 1);
    } else if (control.hasAttribute('data-carousel-next')) {
        goTo(carousel, current + 1);
    } else {
        goTo(carousel, [...carousel.querySelectorAll('[data-carousel-dot]')].indexOf(control));
    }
});

document.addEventListener('keydown', (event) => {
    const carousel = event.target.closest?.('[data-carousel]');

    if (carousel && (event.key === 'ArrowLeft' || event.key === 'ArrowRight')) {
        goTo(carousel, indexOf(carousel.querySelector('[data-carousel-track]')) + (event.key === 'ArrowRight' ? 1 : -1));
    }
});

// Scroll tidak menggelembung, jadi didengarkan pada fase capture.
let ticking = false;

document.addEventListener(
    'scroll',
    (event) => {
        const track = event.target;

        if (!(track instanceof Element) || !track.hasAttribute('data-carousel-track') || ticking) {
            return;
        }

        ticking = true;
        window.requestAnimationFrame(() => {
            ticking = false;
            const index = indexOf(track);

            track.closest('[data-carousel]')?.querySelectorAll('[data-carousel-dot]').forEach((dot, i) => {
                dot.setAttribute('aria-current', i === index ? 'true' : 'false');
            });
        });
    },
    { capture: true, passive: true },
);
