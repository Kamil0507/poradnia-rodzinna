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

/*
 * Katalog badań: filtr grup i szukanie po nazwie.
 *
 * Cała lista przychodzi z serwera. Tutaj tylko chowamy pozycje, które
 * nie pasują — bez JS-a strona pokazuje wszystkie badania, co dla
 * wyszukiwarek i czytników ekranu jest lepsze niż ładowanie listy
 * skryptem.
 */
function initLabCatalog() {
    const root = document.querySelector('[data-lab-catalog]');

    if (!root) {
        return;
    }

    const filters = root.querySelector('[data-lab-filters]');
    const search = root.querySelector('[data-lab-search]');
    const items = Array.from(root.querySelectorAll('[data-lab-category]'));
    const empty = root.querySelector('[data-lab-empty]');
    const subhead = root.querySelector('[data-lab-subhead]');

    if (items.length === 0) {
        return;
    }

    let group = filters?.querySelector('[aria-pressed="true"]')?.dataset.labFilter || 'all';

    function apply() {
        const phrase = (search?.value || '').trim().toLowerCase();
        let visible = 0;

        items.forEach((item) => {
            const matchesGroup = group === 'all'
                || (group === 'popular' && item.dataset.labPopular === '1')
                || item.dataset.labCategory === group;
            // Szukanie zawsze przeszukuje CAŁY katalog: pacjent wpisuje
            // nazwę badania, a nie nazwę grupy, w której ono leży.
            const matchesPhrase = phrase === '' || item.dataset.labName.includes(phrase);
            const show = matchesPhrase && (phrase !== '' || matchesGroup);

            item.hidden = !show;

            if (show) {
                visible += 1;
            }
        });

        if (empty) {
            empty.hidden = visible > 0;
        }

        if (subhead) {
            subhead.hidden = group !== 'popular' || phrase !== '';
        }
    }

    if (filters) {
        filters.hidden = false;

        filters.addEventListener('click', (event) => {
            const button = event.target.closest('[data-lab-filter]');

            if (!button) {
                return;
            }

            group = button.dataset.labFilter;

            filters.querySelectorAll('[data-lab-filter]').forEach((other) => {
                other.setAttribute('aria-pressed', String(other === button));
            });

            apply();
        });
    }

    search?.addEventListener('input', apply);

    apply();
}

initLabCatalog();

/*
 * Mapa dojazdu ładowana dopiero na kliknięcie.
 *
 * Osadzona ramka odpytuje obcy serwer, zanim odwiedzający cokolwiek
 * zrobi — a więc zanim zdąży się na to zgodzić. Tutaj iframe powstaje
 * dopiero po naciśnięciu przycisku, więc przed kliknięciem strona nie
 * łączy się z nikim poza własnym serwerem.
 */
function initMapEmbeds() {
    document.querySelectorAll('[data-map-embed]').forEach((box) => {
        const button = box.querySelector('[data-map-show]');

        if (!button) {
            return;
        }

        button.addEventListener('click', () => {
            const frame = document.createElement('iframe');

            frame.src = box.dataset.mapSrc;
            frame.title = box.dataset.mapTitle || 'Mapa dojazdu';
            frame.loading = 'lazy';
            // Ramka ma tylko pokazać mapę: bez dostępu do kamery,
            // mikrofonu i lokalizacji, i bez prawa do nawigowania nami.
            frame.referrerPolicy = 'no-referrer';
            frame.allow = '';
            frame.setAttribute('sandbox', 'allow-scripts allow-same-origin allow-popups');

            box.replaceChildren(frame);
            box.classList.add('is-loaded');
            frame.focus();
        });
    });
}

initMapEmbeds();
