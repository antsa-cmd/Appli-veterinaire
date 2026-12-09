(() => {
    const toggle = document.querySelector('[data-menu-toggle]');
    const menu = document.querySelector('[data-site-menu]');
    const closeButton = document.querySelector('[data-menu-close]');
    const backdrop = document.querySelector('[data-menu-backdrop]');
    const interactionToast = document.querySelector('[data-interaction-toast]');

    if (!(toggle instanceof HTMLButtonElement)
        || !(menu instanceof HTMLElement)
        || !(closeButton instanceof HTMLButtonElement)
        || !(backdrop instanceof HTMLElement)) {
        return;
    }

    const focusableElements = () => menu.querySelectorAll(
        'a[href], button:not([disabled])'
    );

    const closeMenu = () => {
        menu.classList.remove('is-open');
        menu.setAttribute('aria-hidden', 'true');
        menu.inert = true;
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', 'Ouvrir le menu');
        document.body.classList.remove('site-menu-open');
        backdrop.classList.remove('is-visible');
        window.setTimeout(() => {
            if (!menu.classList.contains('is-open')) {
                backdrop.hidden = true;
            }
        }, 300);
        toggle.focus();
    };

    const openMenu = () => {
        backdrop.hidden = false;
        menu.inert = false;
        menu.setAttribute('aria-hidden', 'false');
        toggle.setAttribute('aria-expanded', 'true');
        toggle.setAttribute('aria-label', 'Fermer le menu');
        document.body.classList.add('site-menu-open');
        window.requestAnimationFrame(() => {
            menu.classList.add('is-open');
            backdrop.classList.add('is-visible');
        });
        closeButton.focus();
    };

    toggle.addEventListener('click', () => {
        if (toggle.getAttribute('aria-expanded') === 'true') {
            closeMenu();
            return;
        }
        openMenu();
    });

    closeButton.addEventListener('click', () => closeMenu());
    backdrop.addEventListener('click', () => closeMenu());
    menu.querySelectorAll('a[href]').forEach((link) => {
        link.addEventListener('click', () => closeMenu());
    });

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const unavailableAction = event.target.closest('[data-unavailable-message]');
        if (!(unavailableAction instanceof HTMLElement)) {
            return;
        }

        event.preventDefault();
        if (!(interactionToast instanceof HTMLElement)) {
            return;
        }

        interactionToast.textContent = unavailableAction.dataset.unavailableMessage || '';
        interactionToast.hidden = false;
        interactionToast.style.animation = 'none';
        void interactionToast.offsetWidth;
        interactionToast.style.animation = '';
    });

    document.addEventListener('keydown', (event) => {
        if (toggle.getAttribute('aria-expanded') !== 'true') {
            return;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            closeMenu();
            return;
        }

        if (event.key !== 'Tab') {
            return;
        }

        const items = focusableElements();
        const firstItem = items[0];
        const lastItem = items[items.length - 1];
        if (event.shiftKey && document.activeElement === firstItem) {
            event.preventDefault();
            lastItem.focus();
        } else if (!event.shiftKey && document.activeElement === lastItem) {
            event.preventDefault();
            firstItem.focus();
        }
    });
})();
