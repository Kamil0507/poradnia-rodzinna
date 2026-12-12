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

import { initConsent } from './consent';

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

}

function initMobileNav() {
    const toggle = document.querySelector('[data-nav-toggle]');
    const nav = document.getElementById('menu-glowne');

    if (!toggle || !nav) {
        return;
    }

    // Bez JS-a menu jest w HTML rozwinięte (is-open) — inaczej strona bez
    // skryptu nie miałaby nawigacji. Ze skryptem CSS zwija je już przy
    // pierwszym malowaniu (klasa „js" z <head>), a tu tylko przełączamy
    // is-expanded. Nic nie zmienia się po wczytaniu, więc treść nie skacze.
    toggle.addEventListener('click', () => {
        const open = nav.classList.toggle('is-expanded');

        toggle.setAttribute('aria-expanded', String(open));
    });

    // Escape zamyka menu i wraca fokusem na przycisk — inaczej osoba
    // korzystająca z klawiatury zostaje uwięziona w rozwiniętej liście.
    // Nasłuch na dokumencie, nie na liście: zaraz po otwarciu fokus
    // stoi jeszcze na przycisku „Menu" i tam Escape też ma działać.
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !nav.classList.contains('is-expanded') || toggle.offsetParent === null) {
            return;
        }

        nav.classList.remove('is-expanded');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.focus();
    });
}

initAccessibilityBar();
initMobileNav();

// Sygnał dla zabezpieczenia w <head>: menu ma działający przycisk.
// „js" dokładamy na wypadek, gdyby zabezpieczenie zdążyło je zdjąć
// (moduł wczytany z opóźnieniem) — wtedy kontrolki wracają.
document.documentElement.classList.add('js', 'js-ready');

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
    const count = root.querySelector('[data-lab-count]');

    if (items.length === 0) {
        return;
    }

    let group = filters?.querySelector('[aria-pressed="true"]')?.dataset.labFilter || 'all';

    let announceTimer;

    /**
     * Ogłoszenie przez region role="status". Najpierw czyścimy, a tekst
     * wpisujemy w następnej klatce — inaczej przy tej samej liczbie
     * wyników treść regionu się nie zmienia i czytnik milczy.
     */
    function announce(text) {
        if (!count) {
            return;
        }

        count.textContent = '';
        window.requestAnimationFrame(() => {
            count.textContent = text;
        });
    }

    /**
     * Lista filtruje się od razu. Opóźniamy tylko komunikat dla czytnika
     * ekranu — przy wpisywaniu nazwy nie ma ogłaszać liczby po każdej
     * literze. Przy pierwszym przebiegu (delay = null) nic nie ogłaszamy:
     * nikt jeszcze niczego nie szukał.
     *
     * @param {number|null} delay
     */
    function apply(delay = 0) {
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

        if (delay === null) {
            return;
        }

        const message = visible > 0
            ? `Znaleziono badań: ${visible}`
            : (empty?.textContent || '').trim();

        window.clearTimeout(announceTimer);
        announceTimer = window.setTimeout(() => announce(message), delay);
    }

    if (filters) {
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

    search?.addEventListener('input', () => apply(400));

    apply(null);

    // Od teraz widoczność pozycji ustalają atrybuty hidden, a nie
    // startowa reguła CSS dla „Popularnych".
    root.classList.add('is-ready');
}

initLabCatalog();

/*
 * Odnośniki do sekcji tekstu łatwego do czytania (#etr) na tej samej stronie.
 *
 * Skrót „Tekst łatwy do czytania" w pasku zawsze prowadzi na osobną
 * stronę /tekst-latwy-do-czytania — skrypt go nie przechwytuje. Odbiorca
 * ETR ma za każdym razem trafić w to samo miejsce, niezależnie od tego,
 * czy bieżąca strona ma własną sekcję (WCAG 3.2.3).
 *
 * Przechwytujemy tylko odnośniki do #etr na TEJ stronie: przewijamy
 * i przenosimy fokus, bo samo przewinięcie nie przestawia czytnika
 * ekranu. Odnośnik na inną stronę nawiguje normalnie.
 *
 * Płynne przewijanie ustępuje, gdy system prosi o ograniczenie ruchu:
 * dla części osób animacja przewijania wywołuje zawroty głowy.
 */
function initEasyReadLink() {
    const section = document.getElementById('etr');

    if (!section) {
        return;
    }

    const gentle = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    document.querySelectorAll('a[href$="#etr"]').forEach((link) => {
        if (new URL(link.href, window.location.href).pathname !== window.location.pathname) {
            return;
        }

        link.addEventListener('click', (event) => {
            event.preventDefault();

            section.scrollIntoView({
                behavior: gentle ? 'auto' : 'smooth',
                block: 'start',
            });

            section.focus({ preventScroll: true });
        });
    });
}

initEasyReadLink();

initConsent();
