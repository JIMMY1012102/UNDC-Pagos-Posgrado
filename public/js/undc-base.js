/* Comportamiento común de la cabecera (guía §2.2): sombra al bajar, salto del contador del carrito, cierre del menú móvil con Escape. */
(() => {
    'use strict';
    document.querySelectorAll('[data-print]').forEach((button) => button.addEventListener('click', () => window.print()));

    const header = document.querySelector('[data-ux-header]');
    if (!header) return;

    const onScroll = () => header.classList.toggle('is-scrolled', window.scrollY > 8);
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    const badge = document.getElementById('cartBadge');
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
    if (badge && 'MutationObserver' in window) {
        let last = badge.textContent;
        new MutationObserver(() => {
            const now = badge.textContent;
            if (Number(now) > Number(last) && !reduce.matches) {
                badge.classList.remove('is-bump');
                void badge.offsetWidth;
                badge.classList.add('is-bump');
            }
            last = now;
        }).observe(badge, { childList: true, characterData: true, subtree: true });
    }

    const drawer = document.getElementById('mobileDrawer');
    drawer?.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => drawer.close()));
})();
