/*
 * JS realizacji „Poradnia Rodzinna".
 *
 * Dwie rzeczy, bez których makieta nie działa: pasek dostępności
 * (rozmiar tekstu, wysoki kontrast) i rozwijane menu na telefonie.
 * Panel Filamenta ma własny, osobny bundle — tu nie ma nic z panelu.
 *
 * Wybór użytkownika trzymamy w localStorage, a nie w ciasteczku: to
 * preferencja wyglądu, nie dane do wysłania na serwer. Nic z tego nie
 * opuszcza przeglądarki i nie wymaga zgody na ciasteczka.
 */

const STORAGE_KEY = 'poradnia:dostepnosc';
const TEXT_SIZES = ['base', 'large', 'largest'];

/**
 * Preferencje muszą dać się odczytać także wtedy, gdy localStorage jest
 * zablokowany (tryb prywatny, polityka przeglądarki) — wtedy przełączniki
 * po prostu działają do końca wizyty.
 */
function readPreferences() {
    try {
        return JSON.parse(window.localStorage.getItem(STORAGE_KEY)) || {};
    } catch {
        return {};
    }
}

function writePreferences(preferences) {
    try {
        window.localStorage.setItem(STORAGE_KEY, JSON.stringify(preferences));
    } catch {
        // Trudno. Ustawienie zadziała do przeładowania strony.
    }
}

function applyPreferences(preferences) {
    const root = document.documentElement;
    const size = TEXT_SIZES.includes(preferences.textSize) ? preferences.textSize : 'base';

    root.dataset.textSize = size;

    if (preferences.contrast === 'high') {
        root.dataset.contrast = 'high';
    } else {
        delete root.dataset.contrast;
    }

    document.querySelectorAll('[data-text-size-option]').forEach((button) => {
        button.setAttribute('aria-pressed', String(button.dataset.textSizeOption === size));
    });

    document.querySelectorAll('[data-contrast-toggle]').forEach((button) => {
        button.setAttribute('aria-pressed', String(preferences.contrast === 'high'));
    });
}

function initAccessibilityBar() {
    const preferences = readPreferences();

    document.querySelectorAll('[data-text-size-option]').forEach((button) => {
        button.addEventListener('click', () => {
            preferences.textSize = button.dataset.textSizeOption;
            writePreferences(preferences);
            applyPreferences(preferences);
        });
    });

    document.querySelectorAll('[data-contrast-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            preferences.contrast = preferences.contrast === 'high' ? 'normal' : 'high';
            writePreferences(preferences);
            applyPreferences(preferences);
        });
    });

    applyPreferences(preferences);

    // Przełączniki są ukryte w HTML i odsłaniamy je dopiero tutaj.
    // Bez JS-a nic by nie zmieniały, a przycisk, który nic nie robi,
    // jest gorszy niż jego brak.
    document.querySelectorAll('[data-a11y-controls]').forEach((group) => {
        group.hidden = false;
    });
}

function initMobileNav() {
    const toggle = document.querySelector('[data-nav-toggle]');
    const nav = document.getElementById('menu-glowne');

    if (!toggle || !nav) {
        return;
    }

    // Bez JS-a menu jest w HTML rozwinięte — inaczej strona bez skryptu
    // nie miałaby nawigacji. Dopiero tutaj je zwijamy i pokazujemy przycisk.
    nav.classList.remove('is-open');
    toggle.hidden = false;

    toggle.addEventListener('click', () => {
        const open = nav.classList.toggle('is-open');

        toggle.setAttribute('aria-expanded', String(open));
    });

    // Escape zamyka menu i wraca fokusem na przycisk — inaczej osoba
    // korzystająca z klawiatury zostaje uwięziona w rozwiniętej liście.
    nav.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }

        nav.classList.remove('is-open');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.focus();
    });
}

initAccessibilityBar();
initMobileNav();
