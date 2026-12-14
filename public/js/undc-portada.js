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

    const catalogueList = document.querySelector('[data-portada-destacados]');
    const catalogueStatus = document.querySelector('[data-portada-status]');
    const catalogueRetry = document.querySelector('[data-portada-retry]');
    const cartCount = document.querySelector('[data-portada-cart-count]');
    const liveMessage = document.querySelector('[data-portada-live]');
    const featuredPrevious = document.querySelector('[data-portada-featured-prev]');
    const featuredNext = document.querySelector('[data-portada-featured-next]');
    const scrollFeatured = direction => {
        if (!catalogueList) return;
        const card = catalogueList.querySelector('.portada-featured-card');
        catalogueList.scrollBy({ left: direction * (card?.getBoundingClientRect().width + 20 || catalogueList.clientWidth), behavior: 'smooth' });
    };
    featuredPrevious?.addEventListener('click', () => scrollFeatured(-1));
    featuredNext?.addEventListener('click', () => scrollFeatured(1));
    const categories = [
        { slug: 'admision', label: 'Admisión', aliases: ['admision', 'admission'] },
        { slug: 'matricula_pensiones', label: 'Matrícula y pensiones', aliases: ['matricula_pensiones', 'tuition'] },
        { slug: 'tramites_academicos', label: 'Trámites académicos', aliases: ['tramites_academicos', 'tramites', 'transfers'] },
        { slug: 'certificados_constancias', label: 'Certificados y constancias', aliases: ['certificados_constancias', 'certificates'] },
        { slug: 'tesis_grados', label: 'Tesis y grados', aliases: ['tesis_grados', 'degrees'] },
        { slug: 'servicios_administrativos', label: 'Servicios administrativos', aliases: ['servicios_administrativos', 'administrative'] },
    ];
    const normalizeKey = value => String(value ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .trim()
        .toLocaleLowerCase()
        .replace(/[^a-z0-9]+/g, '_')
        .replace(/^_+|_+$/g, '');
    const categoryFor = item => {
        const category = normalizeKey(item.category);
        const name = normalizeKey(item.category_name);
        return categories.find(group => group.aliases.includes(category) || normalizeKey(group.label) === name) ?? null;
    };
    const figureForCategory = item => {
        const group = categoryFor(item);
        if (!group) return '/assets/portada/servicios-administrativos.svg';
        const figures = {
            admision: '/assets/portada/admision.svg',
            matricula_pensiones: '/assets/portada/matricula-y-pensiones.svg',
            tramites_academicos: '/assets/portada/tramites-academicos.svg',
            certificados_constancias: '/assets/portada/certificados-y-constancias.svg',
            tesis_grados: '/assets/portada/tesis-y-grados.svg',
            servicios_administrativos: '/assets/portada/servicios-administrativos.svg',
        };
        return figures[group.slug];
    };
    const requestData = async (path, method = 'GET', body = null, token = sessionStorage.getItem('undc_cart_token')) => {
        const headers = { Accept: 'application/json' };
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
        if (csrf) headers['X-CSRF-TOKEN'] = csrf;
        if (body !== null) headers['Content-Type'] = 'application/json';
        if (token) headers.Authorization = `Bearer ${token}`;

        const response = await fetch(path, {
            method,
            credentials: 'same-origin',
            headers,
            ...(body === null ? {} : { body: JSON.stringify(body) }),
        });
        let payload;
        try {
            payload = await response.json();
        } catch {
            throw new Error('El servidor devolvió una respuesta no válida.');
        }
        if (!response.ok || payload.success === false) {
            const error = new Error(payload.message || 'No se pudo completar la operación.');
            error.status = response.status;
            throw error;
        }
        return payload.data;
    };
    const setCatalogueStatus = (message, isError = false) => {
        if (catalogueStatus) {
            catalogueStatus.textContent = message;
            catalogueStatus.hidden = !message;
            catalogueStatus.setAttribute('role', isError ? 'alert' : 'status');
        }
        if (catalogueRetry) catalogueRetry.hidden = !isError;
    };
    const announce = (message, isError = false) => {
        if (!liveMessage) return;
        liveMessage.textContent = message;
        liveMessage.setAttribute('role', isError ? 'alert' : 'status');
    };
    const paintCartCount = cart => {
        if (!cartCount) return;
        const count = Number(cart?.items_count ?? cart?.items?.length ?? 0);
        const safeCount = Number.isSafeInteger(count) && count >= 0 ? count : 0;
        cartCount.textContent = String(safeCount);
        const cartLink = cartCount.closest('a');
        if (cartLink) {
            cartLink.setAttribute('aria-label', safeCount === 1 ? 'Mi carrito, 1 trámite' : `Mi carrito, ${safeCount} trámites`);
        }
    };
    let catalogueRequest = 0;
    const loadCatalogue = async () => {
        if (!catalogueList) return;
        const request = ++catalogueRequest;
        if (catalogueRetry) catalogueRetry.disabled = true;
        setCatalogueStatus('Consultando el catálogo oficial.');

        try {
            const officeData = await requestData('/api/v1/tienda/catalogo/oficinas');
            if (!Array.isArray(officeData)) throw new Error('Respuesta de oficinas no válida.');
            const offices = officeData.filter(office => Number.isSafeInteger(Number(office.id)) && Number(office.id) > 0);
            const results = await Promise.all(offices.map(async office => {
                const query = new URLSearchParams({ office_id: String(office.id) });
                const data = await requestData(`/api/v1/tienda/catalogo?${query}`);
                if (!Array.isArray(data)) throw new Error('Respuesta de catálogo no válida.');
                return data;
            }));
            if (request !== catalogueRequest) return;

            const items = results.flat().filter(item =>
                item && Number.isSafeInteger(Number(item.id)) && Number(item.id) > 0 &&
                typeof item.name === 'string' && item.name.trim() !== ''
            );
            categories.forEach(group => {
                const link = document.querySelector(`[data-portada-categoria="${group.slug}"]`);
                const counter = link?.querySelector('[data-portada-contador]');
                if (!link || !counter) return;
                const matching = items.filter(item => categoryFor(item) === group);
                const slugs = [...new Set(matching.map(item => String(item.category ?? '').trim()).filter(Boolean))];
                const visible = matching.length > 0 && slugs.length === 1;
                link.hidden = !visible;
                counter.hidden = !matching.length;
                counter.textContent = String(matching.length);
                if (visible) link.href = `/tienda/catalogo?category=${encodeURIComponent(slugs[0])}`;
            });

            const featured = items.slice(0, 4);
            catalogueList.replaceChildren(...featured.map(createCard));
            setCatalogueStatus(items.length ? '' : 'No hay trámites publicados disponibles.');
        } catch {
            if (request !== catalogueRequest) return;
            catalogueList.replaceChildren();
            categories.forEach(group => {
                const link = document.querySelector(`[data-portada-categoria="${group.slug}"]`);
                const counter = link?.querySelector('[data-portada-contador]');
                if (link) link.hidden = true;
                if (counter) {
                    counter.textContent = '';
                    counter.hidden = true;
                }
            });
            setCatalogueStatus('No pudimos cargar el catálogo. Inténtalo nuevamente.', true);
        } finally {
            if (request === catalogueRequest && catalogueRetry) catalogueRetry.disabled = false;
        }
    };
    function createCard(item) {
        const group = categoryFor(item);
        const card = document.createElement('li');
        card.className = 'portada-featured-card';
        card.dataset.portadaItem = '';

        const art = document.createElement('div');
        art.className = 'portada-featured-art';
        art.setAttribute('aria-hidden', 'true');
        const illustration = document.createElement('img');
        illustration.src = figureForCategory(item);
        illustration.alt = '';
        illustration.width = 140;
        illustration.height = 112;
        illustration.loading = 'lazy';
        illustration.decoding = 'async';
        art.append(illustration);

        const content = document.createElement('div');
        content.className = 'portada-featured-content';
        if (item.category_name) {
            const category = document.createElement('span');
            category.className = 'portada-featured-category';
            category.textContent = item.category_name;
            content.append(category);
        }
        if (typeof item.code === 'string' && item.code.trim()) {
            const code = document.createElement('span');
            code.className = 'portada-featured-code';
            code.textContent = `Cód. ${item.code.trim()}`;
            content.append(code);
        }
        const name = document.createElement('h4');
        name.className = 'portada-featured-name';
        name.textContent = item.name;
        content.append(name);

        const price = document.createElement('strong');
        price.className = 'portada-featured-price';
        const amount = String(item.reference_amount ?? '');
        price.textContent = /^\d+(?:\.\d{1,2})?$/.test(amount)
            ? `S/ ${Number(amount).toFixed(2)}`
            : 'Por confirmar';
        content.append(price);

        const addButton = document.createElement('button');
        addButton.className = 'portada-featured-add';
        addButton.type = 'button';
        addButton.dataset.portadaAdd = '';
        addButton.dataset.catalogItemId = String(item.id);
        addButton.innerHTML = '<span aria-hidden="true">🛒</span> + Agregar';
        addButton.setAttribute('aria-label', `Agregar ${item.name} al carrito`);
        addButton.setAttribute('aria-pressed', 'false');
        if (item.orderable === false) {
            addButton.disabled = true;
            addButton.textContent = 'No disponible';
            addButton.setAttribute('aria-label', `${item.name}: no disponible para agregar`);
        }
        content.append(addButton);
        card.append(art, content);
        return card;
    }

    const readCart = async () => {
        try {
            const cart = await requestData('/api/v1/tienda/carritos/actual');
            paintCartCount(cart);
        } catch (error) {
            if ([401, 404].includes(error.status)) {
                paintCartCount(null);
                return;
            }
            announce('No se pudo consultar el carrito. Inténtalo nuevamente.', true);
        }
    };
    let cartRequest = null;
    const ensureCart = () => {
        if (!cartRequest) {
            cartRequest = (async () => {
                const token = sessionStorage.getItem('undc_cart_token');
                try {
                    return await requestData('/api/v1/tienda/carritos/actual', 'GET', null, token);
                } catch (error) {
                    if (![401, 404].includes(error.status)) throw error;
                    if (token) sessionStorage.removeItem('undc_cart_token');
                }
                const created = await requestData('/api/v1/tienda/carritos', 'POST');
                if (!created || typeof created.token !== 'string' || !created.cart) {
                    throw new Error('No se pudo iniciar el carrito.');
                }
                sessionStorage.setItem('undc_cart_token', created.token);
                paintCartCount(created.cart);
                return created.cart;
            })().finally(() => {
                cartRequest = null;
            });
        }
        return cartRequest;
    };
    let cartBumpTimer = null;
    const bumpCartCount = () => {
        if (!cartCount) return;
        cartCount.classList.remove('is-bumping');
        void cartCount.offsetWidth;
        cartCount.classList.add('is-bumping');
        window.clearTimeout(cartBumpTimer);
        cartBumpTimer = window.setTimeout(() => cartCount.classList.remove('is-bumping'), 500);
    };
    // Bolita viajera: la ilustración del trámite vuela desde su tarjeta hasta «Mi carrito».
    const flyToCart = button => {
        const card = button.closest('.portada-featured-card');
        const image = card?.querySelector('.portada-featured-art img');
        const target = [...document.querySelectorAll('.portada-cart')].find(item => item.offsetParent !== null);
        if (!image || !target || typeof Element.prototype.animate !== 'function'
            || window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) return;
        const flyer = document.createElement('div');
        flyer.className = 'portada-cart-flyer';
        flyer.setAttribute('aria-hidden', 'true');
        const picture = document.createElement('img');
        picture.alt = '';
        picture.src = image.currentSrc || image.src;
        const plus = document.createElement('span');
        plus.textContent = '+1';
        flyer.append(picture, plus);
        document.body.append(flyer);
        const from = image.getBoundingClientRect();
        const to = target.getBoundingClientRect();
        const x0 = from.left + from.width / 2 - 42;
        const y0 = from.top + from.height / 2 - 42;
        const x1 = to.left + to.width / 2 - 42;
        const y1 = to.top + to.height / 2 - 42;
        const run = flyer.animate([
            { transform: `translate(${x0}px,${y0}px) scale(1)`, opacity: 1 },
            { transform: `translate(${(x0 + x1) / 2}px,${Math.min(y0, y1) - 60}px) scale(1.08)`, opacity: 1, offset: .45 },
            { transform: `translate(${x1}px,${y1}px) scale(.22)`, opacity: .4 },
        ], { duration: 720, easing: 'cubic-bezier(.45,.05,.35,1)' });
        run.onfinish = () => {
            flyer.remove();
            target.animate?.([{ scale: '1' }, { scale: '1.06' }, { scale: '1' }], { duration: 360, easing: 'ease-out' });
        };
        run.oncancel = () => flyer.remove();
    };
    catalogueList?.addEventListener('click', async event => {
        const button = event.target.closest('[data-portada-add]');
        if (!button || button.disabled) return;
        button.disabled = true;
        button.textContent = 'Agregando…';
        try {
            await ensureCart();
            const token = sessionStorage.getItem('undc_cart_token');
            const cart = await requestData('/api/v1/tienda/carritos/actual/items', 'POST', {
                catalog_item_id: Number(button.dataset.catalogItemId),
                quantity: 1,
            }, token);
            flyToCart(button);
            paintCartCount(cart);
            bumpCartCount();
            button.innerHTML = '<span aria-hidden="true">✓</span> Agregado';
            button.setAttribute('aria-pressed', 'true');
            button.setAttribute('aria-label', 'Trámite agregado al carrito');
            announce('¡Trámite agregado al carrito!');
        } catch (error) {
            button.disabled = false;
            button.innerHTML = '<span aria-hidden="true">🛒</span> + Agregar';
            announce(`No se pudo agregar el trámite al carrito. ${error.message}`, true);
        }
    });
    catalogueRetry?.addEventListener('click', loadCatalogue);
    const updateLanguageCode = () => {
        const language = document.documentElement.lang === 'en' ? 'en' : 'es';
        document.querySelectorAll('.portada-language').forEach(picker => {
            const code = picker.querySelector('.portada-language-code');
            const button = picker.querySelector('.language-button');
            const menu = picker.querySelector('.language-menu');
            if (code) code.textContent = language.toUpperCase();
            if (button) button.setAttribute('aria-label', language === 'en' ? 'Change language' : 'Cambiar idioma');
            if (menu) menu.hidden = true;
        });
    };
    document.querySelectorAll('[data-language-picker]').forEach(picker => {
        const button = picker.querySelector('.language-button');
        const menu = picker.querySelector('.language-menu');
        if (!button || !menu) return;
        button.setAttribute('aria-pressed', String(document.documentElement.lang === 'en'));
        button.addEventListener('click', () => {
            const opening = menu.hidden;
            menu.hidden = !opening;
            button.setAttribute('aria-expanded', String(opening));
        });
        menu.querySelectorAll('[data-language]').forEach(option => {
            option.setAttribute('aria-pressed', String(option.dataset.language === document.documentElement.lang));
            option.addEventListener('click', () => {
                const language = option.dataset.language === 'en' ? 'en' : 'es';
                document.documentElement.lang = language;
                button.setAttribute('aria-pressed', String(language === 'en'));
                menu.hidden = true;
                button.setAttribute('aria-expanded', 'false');
                picker.querySelectorAll('[data-language]').forEach(choice => {
                    choice.setAttribute('aria-pressed', String(choice.dataset.language === language));
                });
                updateLanguageCode();
            });
        });
    });
    updateLanguageCode();
    new MutationObserver(updateLanguageCode).observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['lang'],
    });
    void readCart();
    void loadCatalogue();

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
