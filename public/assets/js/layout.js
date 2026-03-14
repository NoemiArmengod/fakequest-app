/**
 * Gestió del menú lateral en dispositius mòbils.
 *
 * Aquest script controla l'obertura i el tancament del menú lateral
 * mitjançant el botó "hamburguesa" i un overlay de fons.
 *
 */

// Lògica encapsulada dins d'una IIFE (Immediately Invoked Function Expression)
(() => {

    // Recupera els elements implicat i els desa a una constant
    const burger = document.querySelector('.layout-burger');
    const overlay = document.querySelector('[data-overlay]');

    // Si no hi ha valor a les constants anteriors, no s'executa cap lògica
    if (!burger || !overlay) return;

    /**
     * Obre el menú lateral:
     * - Afegeix una classe al body
     * - Mostra l'overlay
     * - Actualitza l'estat ARIA del botó
     */
    const openMenu = () => {
        document.body.classList.add('is-menu-open');
        overlay.hidden = false;
        burger.setAttribute('aria-expanded', 'true');
    };

    const closeMenu = () => {
        document.body.classList.remove('is-menu-open');
        overlay.hidden = true;
        burger.setAttribute('aria-expanded', 'false');
    };

    // Toggle del menú en fer clic al botó hamburguesa
    burger.addEventListener('click', () => {
        const isOpen = document.body.classList.contains('is-menu-open');
        isOpen ? closeMenu() : openMenu();
    });

    // Tanca el menú si l'usuari clica sobre l'overlay
    overlay.addEventListener('click', closeMenu);
})();
