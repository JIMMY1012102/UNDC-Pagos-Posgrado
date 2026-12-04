(() => {
    'use strict';

    const carousel = document.querySelector('[data-portada-carousel]');
    const header = document.querySelector('[data-portada-header]');
    const menuToggle = document.querySelector('[data-portada-menu-toggle]');
    const mobileMenu = document.getElementById('portada-mobile-menu');

    if (header) {
        const updateHeader = () => header.classList.toggle('is-scrolled', window.scrollY > 8);
        window.addEventListener('scroll', updateHeader, { passive: true });
        updateHeader();
    }

    if (menuToggle && mobileMenu) {
        const closeMenu = () => {
            menuToggle.setAttribute('aria-expanded', 'false');
            menuToggle.setAttribute('aria-label', 'Abrir menú');
            mobileMenu.hidden = true;
        };

        menuToggle.addEventListener('click', () => {
            const opening = menuToggle.getAttribute('aria-expanded') !== 'true';
            menuToggle.setAttribute('aria-expanded', String(opening));
            menuToggle.setAttribute('aria-label', opening ? 'Cerrar menú' : 'Abrir menú');
            mobileMenu.hidden = !opening;
        });

        mobileMenu.addEventListener('click', event => {
            if (event.target.closest('a')) closeMenu();
        });

        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && !mobileMenu.hidden) {
                closeMenu();
                menuToggle.focus();
            }
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth > 760) closeMenu();
        }, { passive: true });
    }

    if (!carousel) return;

    const slides = Array.from(carousel.querySelectorAll('[data-portada-slide]'));
    const indicators = Array.from(carousel.querySelectorAll('[data-portada-indicator]'));
    const slideRegion = carousel.querySelector('[data-portada-slides]');
    const count = carousel.querySelector('[data-portada-count]');
    const pauseButton = carousel.querySelector('[data-portada-pause]');
    const pauseIcon = pauseButton?.querySelector('.portada-pause-icon');
    const playIcon = pauseButton?.querySelector('.portada-play-icon');
    const previousButton = carousel.querySelector('[data-portada-prev]');
    const nextButton = carousel.querySelector('[data-portada-next]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const duration = 7000;
    let activeIndex = 0;
    let paused = reducedMotion.matches;
    let timer = null;

    if (slides.length === 0 || indicators.length !== slides.length) return;

    const clearTimer = () => {
        if (timer !== null) window.clearTimeout(timer);
        timer = null;
    };

    const paint = () => {
        slides.forEach((slide, index) => {
            const active = index === activeIndex;
            slide.classList.toggle('is-active', active);
            slide.setAttribute('aria-hidden', String(!active));
            slide.inert = !active;
        });

        indicators.forEach((indicator, index) => {
            const fill = indicator.querySelector('.portada-progress-fill');
            if (index === activeIndex) {
                indicator.setAttribute('aria-current', 'true');
                if (fill) {
                    fill.style.animation = 'none';
                    fill.style.transform = paused ? 'scaleX(1)' : 'scaleX(0)';
                    if (!paused) {
                        void fill.offsetWidth;
                        fill.style.animation = '';
                    }
                }
            } else {
                indicator.removeAttribute('aria-current');
                if (fill) {
                    fill.style.animation = 'none';
                    fill.style.transform = 'scaleX(0)';
                }
            }
        });

        if (count) count.textContent = `${activeIndex + 1} de ${slides.length}`;
        if (slideRegion) {
            if (paused) slideRegion.setAttribute('aria-live', 'polite');
            else slideRegion.removeAttribute('aria-live');
        }
        if (pauseButton) {
            pauseButton.setAttribute('aria-label', paused ? 'Reanudar carrusel' : 'Pausar carrusel');
        }
        if (pauseIcon) pauseIcon.hidden = paused;
        if (playIcon) playIcon.hidden = !paused;
    };

    const schedule = () => {
        clearTimer();
        if (paused) return;
        timer = window.setTimeout(() => {
            activeIndex = (activeIndex + 1) % slides.length;
            paint();
            schedule();
        }, duration);
    };

    const goTo = index => {
        activeIndex = (index + slides.length) % slides.length;
        paint();
        schedule();
    };

    previousButton?.addEventListener('click', () => goTo(activeIndex - 1));
    nextButton?.addEventListener('click', () => goTo(activeIndex + 1));
    indicators.forEach((indicator, index) => indicator.addEventListener('click', () => goTo(index)));

    pauseButton?.addEventListener('click', () => {
        paused = !paused;
        paint();
        schedule();
    });

    carousel.addEventListener('keydown', event => {
        if (event.key === 'ArrowLeft') {
            event.preventDefault();
            goTo(activeIndex - 1);
        } else if (event.key === 'ArrowRight') {
            event.preventDefault();
            goTo(activeIndex + 1);
        }
    });

    let touchStartX = null;
    carousel.addEventListener('touchstart', event => {
        touchStartX = event.touches[0]?.clientX ?? null;
    }, { passive: true });
    carousel.addEventListener('touchend', event => {
        if (touchStartX === null) return;
        const delta = event.changedTouches[0].clientX - touchStartX;
        touchStartX = null;
        if (Math.abs(delta) > 50) goTo(activeIndex + (delta < 0 ? 1 : -1));
    }, { passive: true });

    reducedMotion.addEventListener?.('change', event => {
        if (event.matches) {
            paused = true;
            paint();
            clearTimer();
        }
    });

    paint();
    schedule();
})();
