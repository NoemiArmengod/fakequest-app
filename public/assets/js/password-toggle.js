/**
 * Toggle de visibilitat de contrasenya.
 *
 * Aquest script permet mostrar o ocultar el contingut dels camps de contrasenya
 * mitjançant un botó amb icona (ull).
 * 
 * Canvia el tipus d'input (text o password) i així mostra o oculta el contingut
 *
 */

document.addEventListener('click', (e) => {
    // Comprova si el clic s'ha fet sobre un botó de toggle (o un fill seu)
    const toggle = e.target.closest('.password-toggle');
    if (!toggle) return;

    // Recupera tots els elements implicats i els desa en diferents constants
    const field = toggle.closest('.field-password');
    const input = field.querySelector('input');
    const icon = toggle.querySelector('i');
    const isPassword = input.type === 'password';

    // Alterna el tipus de l'input, quan és "text" es mostra el contingut
    input.type = isPassword ? 'text' : 'password';

    // Actualitza la icona segons el tipus d'input
    icon.classList.toggle('fa-eye', !isPassword);
    icon.classList.toggle('fa-eye-slash', isPassword);
});
