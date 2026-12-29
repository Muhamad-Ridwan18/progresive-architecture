// Menu kecil di kanan atas (SRS FR-FE-002). Tanpa JavaScript, tautan yang sama tersedia di footer.
const toggle = document.getElementById('menu-toggle');
const menu = document.getElementById('site-menu');
const close = document.getElementById('menu-close');

if (toggle && menu && close) {
    const open = () => {
        menu.hidden = false;
        toggle.setAttribute('aria-expanded', 'true');
        close.focus();
    };

    const dismiss = () => {
        menu.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
        toggle.focus();
    };

    toggle.addEventListener('click', open);
    close.addEventListener('click', dismiss);

    document.addEventListener('keydown', (event) => {
        if (menu.hidden) {
            return;
        }

        if (event.key === 'Escape') {
            dismiss();

            return;
        }

        // Fokus keyboard tetap di dalam menu selama terbuka (WCAG 2.4.3).
        if (event.key === 'Tab') {
            const focusable = [...menu.querySelectorAll('a[href], button')];
            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    // Pindah halaman lewat tautan menu: tidak perlu menutup manual, tetapi kembalikan scroll body.
    menu.addEventListener('click', (event) => {
        const link = event.target.closest('a');

        if (!link) {
            return;
        }

        document.body.style.overflow = '';

        // Tautan ke bagian di halaman yang sedang dibuka (mis. "About" di homepage): tutup menu lalu geser halus ke
        // bagian itu tanpa memuat ulang halaman.
        const target = link.hash && link.pathname === location.pathname ? document.querySelector(link.hash) : null;

        // Tautan ke halaman yang sedang dibuka tanpa bagian (mis. "Home" di homepage): tutup menu dan kembali ke atas
        // dengan halus, tanpa memuat ulang.
        const sameDocument = !link.hash && link.pathname === location.pathname && link.search === location.search;

        if (sameDocument) {
            event.preventDefault();
            menu.hidden = true;
            toggle.setAttribute('aria-expanded', 'false');
            window.scrollTo({ top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
            history.replaceState({}, '', link.pathname + link.search);

            return;
        }

        if (target) {
            event.preventDefault();
            menu.hidden = true;
            toggle.setAttribute('aria-expanded', 'false');
            target.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
            history.pushState({}, '', link.hash);
        }
    });

    // Klik di luar panel menutup menu (latar penuh layar transparan).
    menu.addEventListener('click', (event) => {
        if (!event.target.closest('a, button') && !event.target.closest('.bg-overlay')) {
            dismiss();
        }
    });

    // Penanda halaman aktif di homepage: "Home" dan "About" berada di halaman yang sama, jadi yang aktif mengikuti
    // posisi scroll: "About" setelah bagian About mencapai bawah header, selain itu "Home".
    const aboutSection = document.getElementById('about');
    const homeLink = [...menu.querySelectorAll('a[data-menu-link]')].find((a) => a.pathname === location.pathname && !a.hash);
    const aboutLink = [...menu.querySelectorAll('a[data-menu-link]')].find((a) => a.pathname === location.pathname && a.hash === '#about');

    if (aboutSection && homeLink && aboutLink) {
        const header = () => parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--header-height')) || 64;
        let ticking = false;

        const syncCurrent = () => {
            ticking = false;
            const onAbout = aboutSection.getBoundingClientRect().top <= header() + 40;

            aboutLink.toggleAttribute('aria-current', onAbout);
            homeLink.toggleAttribute('aria-current', !onAbout);

            if (onAbout) {
                aboutLink.setAttribute('aria-current', 'page');
            } else {
                homeLink.setAttribute('aria-current', 'page');
            }
        };

        window.addEventListener(
            'scroll',
            () => {
                if (!ticking) {
                    ticking = true;
                    window.requestAnimationFrame(syncCurrent);
                }
            },
            { passive: true },
        );
        syncCurrent();
    }
}

