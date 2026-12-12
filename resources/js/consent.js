/*
 * Menedżer zgód na pliki cookies.
 *
 * Skrypty opcjonalne przychodzą z serwera jako
 * <script type="text/plain" data-consent="kategoria"> — przeglądarka ich
 * nie wykonuje. Ramki (mapa) mają adres w data-src zamiast src. Dopiero
 * zgoda na kategorię zamienia jedno i drugie na działające elementy.
 * Bez JS-a nic się więc nie uruchamia, a baner (atrybut hidden) się
 * nie pokazuje — nie ma czego odmawiać.
 *
 * Dostępność:
 * - baner to region na dole, nie modal: strona zostaje dostępna,
 *   a fokus nie jest więziony;
 * - „Akceptuję" i „Odrzucam" wyglądają tak samo (RODO, bez dark patterns);
 * - po wyborze fokus wraca tam, skąd przyszedł, a gdy przyszedł znikąd
 *   (baner przy wejściu na stronę) — na początek treści;
 * - Escape zwija panel ustawień, ale nie zamyka banera bez wyboru;
 * - wynik zapisu ogłasza region role="status".
 *
 * Wybór trzymamy w localStorage razem z wersją zgody. Gdy wersja na
 * serwerze się zmieni (np. doszła nowa kategoria), baner wraca.
 */

const STORAGE_KEY = 'poradnia:zgody';

function readConfig() {
    const element = document.getElementById('consent-config');

    if (!element) {
        return null;
    }

    try {
        const config = JSON.parse(element.textContent);

        return config && typeof config.version === 'string' && Array.isArray(config.categories)
            ? config
            : null;
    } catch {
        return null;
    }
}

function readChoice(version) {
    try {
        const choice = JSON.parse(window.localStorage.getItem(STORAGE_KEY));

        return choice && choice.version === version && typeof choice.granted === 'object'
            ? choice
            : null;
    } catch {
        return null;
    }
}

function writeChoice(choice) {
    try {
        window.localStorage.setItem(STORAGE_KEY, JSON.stringify(choice));
    } catch {
        // Zablokowany localStorage: wybór działa do końca wizyty.
    }
}

/**
 * Zamienia uśpiony <script type="text/plain"> na wykonywalny. Samo
 * przestawienie atrybutu type nie wystarcza — przeglądarka wykonuje
 * tylko nowo wstawiony węzeł. Pierwotny typ (np. module) jest w data-type.
 */
function activateScript(placeholder) {
    const script = document.createElement('script');

    for (const { name, value } of Array.from(placeholder.attributes)) {
        if (!['type', 'data-type', 'data-consent', 'data-src'].includes(name)) {
            script.setAttribute(name, value);
        }
    }

    if (placeholder.dataset.type) {
        script.type = placeholder.dataset.type;
    }

    // Wstawiony dynamicznie <script src> jest domyślnie asynchroniczny,
    // więc inline'owy init (GTM, Meta Pixel) ruszyłby przed biblioteką.
    // Skrypt zewnętrzny bez [async] wstawiamy jako synchroniczny i czekamy
    // na jego wczytanie, zanim obudzimy następny.
    let done = Promise.resolve();

    if (placeholder.dataset.src) {
        if (!placeholder.hasAttribute('async')) {
            script.async = false;
            done = new Promise((resolve) => {
                script.onload = resolve;
                script.onerror = resolve;
            });
        }

        script.src = placeholder.dataset.src;
    } else {
        script.textContent = placeholder.textContent;
    }

    placeholder.replaceWith(script);

    return done;
}

/**
 * Ramki, obrazy i media dostają adres dopiero po zgodzie
 * (data-src → src, data-srcset → srcset). Ramka mapy jest do tego
 * czasu ukryta, a jej zastępnik znika.
 */
function activateMedia(element) {
    if (element.dataset.srcset) {
        element.srcset = element.dataset.srcset;
        element.removeAttribute('data-srcset');
    }

    if (element.dataset.src) {
        element.src = element.dataset.src;
        element.removeAttribute('data-src');
    }

    element.hidden = false;

    // <source> w <video>/<audio>: odtwarzacz musi przeładować listę źródeł.
    if (element.tagName === 'SOURCE' && typeof element.parentElement?.load === 'function') {
        element.parentElement.load();
    }
}

/**
 * Media budzimy od razu (fokus może zaraz trafić na ramkę), skrypty po
 * kolei, w kolejności z dokumentu — każdy czeka na poprzedni.
 */
function activateMediaOf(category) {
    document.querySelectorAll(`[data-consent="${category}"]:is([data-src], [data-srcset]):not(script)`).forEach(activateMedia);
    document.querySelectorAll(`[data-consent-placeholder="${category}"]`).forEach((placeholder) => {
        placeholder.hidden = true;
    });
}

async function activateScriptsOf(category) {
    for (const placeholder of document.querySelectorAll(`script[type="text/plain"][data-consent="${category}"]`)) {
        await activateScript(placeholder);
    }
}

function activate(category) {
    return activateAll([category]);
}

/**
 * Media wszystkich kategorii synchronicznie — zaraz po wywołaniu ramka
 * jest widoczna i może dostać fokus. Skrypty potem, kategoria po kategorii.
 */
async function activateAll(categories) {
    categories.forEach(activateMediaOf);

    for (const category of categories) {
        await activateScriptsOf(category);
    }
}

/** Sygnały Consent Mode dla GA działającego już na stronie. */
const GTAG_STORAGE = {
    analytics: ['analytics_storage'],
    marketing: ['ad_storage', 'ad_user_data', 'ad_personalization'],
};

function denyInGtag(category) {
    const keys = GTAG_STORAGE[category];

    if (!keys || typeof window.gtag !== 'function') {
        return;
    }

    window.gtag('consent', 'update', Object.fromEntries(keys.map((key) => [key, 'denied'])));
}

/** Usuwa ciasteczka wycofanej kategorii, jeśli config podaje ich nazwy. */
function removeCookies(patterns) {
    const names = document.cookie.split(';').map((pair) => pair.split('=')[0].trim()).filter(Boolean);
    // GA zapisuje _ga na najwyższej możliwej domenie (np. .creospacetech.pl),
    // więc kasujemy na bieżącej i na każdej nadrzędnej, z kropką i bez.
    const parts = window.location.hostname.split('.');
    const hosts = [''];

    for (let i = 0; i < parts.length - 1; i += 1) {
        const domain = parts.slice(i).join('.');
        hosts.push(domain, `.${domain}`);
    }

    (patterns || []).forEach((pattern) => {
        const matches = pattern.endsWith('*')
            ? (name) => name.startsWith(pattern.slice(0, -1))
            : (name) => name === pattern;

        names.filter(matches).forEach((name) => {
            hosts.forEach((domain) => {
                document.cookie = `${name}=; Max-Age=0; path=/${domain ? `; domain=${domain}` : ''}`;
            });
        });
    });
}

export function initConsent() {
    const config = readConfig();

    if (!config) {
        // Podgląd szkicu (albo baner wyłączony): nie ma komu dać zgody,
        // więc przycisk „Pokaż mapę" byłby martwy. Zostaje sam odnośnik.
        document.querySelectorAll('[data-consent-allow]').forEach((button) => {
            button.hidden = true;
        });

        return;
    }

    const banner = document.querySelector('[data-consent-banner]');
    const settings = banner?.querySelector('[data-consent-settings]');
    const settingsToggle = banner?.querySelector('[data-consent-open-settings]');
    const status = document.querySelector('[data-consent-status]');
    const required = config.categories.filter((category) => category.required).map((category) => category.key);
    const optional = config.categories.filter((category) => !category.required).map((category) => category.key);

    let choice = readChoice(config.version);
    let returnFocusTo = null;

    // Skąd przyszedł fokus do banera — tam go oddamy po wyborze.
    document.addEventListener('focusin', (event) => {
        if (banner && !banner.contains(event.target)) {
            returnFocusTo = event.target;
        }
    });

    function announce(message) {
        if (!status) {
            return;
        }

        status.textContent = '';
        window.requestAnimationFrame(() => {
            status.textContent = message;
        });
    }

    function syncCheckboxes() {
        settings?.querySelectorAll('input[type="checkbox"][name]').forEach((checkbox) => {
            checkbox.checked = required.includes(checkbox.name) || Boolean(choice?.granted[checkbox.name]);
        });
    }

    function setSettingsOpen(open) {
        if (!settings || !settingsToggle) {
            return;
        }

        settings.hidden = !open;
        settingsToggle.setAttribute('aria-expanded', String(open));
    }

    function showBanner({ withSettings = false } = {}) {
        if (!banner) {
            return;
        }

        syncCheckboxes();
        banner.hidden = false;
        setSettingsOpen(withSettings);
        document.documentElement.classList.add('has-consent-banner');
        updateBannerHeight();
    }

    function hideBanner() {
        if (!banner) {
            return;
        }

        const hadFocus = banner.contains(document.activeElement);

        banner.hidden = true;
        setSettingsOpen(false);
        document.documentElement.classList.remove('has-consent-banner');
        document.documentElement.style.removeProperty('--consent-height');

        if (!hadFocus) {
            return;
        }

        if (returnFocusTo && document.contains(returnFocusTo) && returnFocusTo.offsetParent !== null) {
            returnFocusTo.focus();
        } else {
            document.getElementById('main')?.focus();
        }
    }

    // Wysokość banera trafia do zmiennej CSS: strona dostaje tyle miejsca
    // na dole, a przeglądarka przewija fokus ponad baner (scroll-padding),
    // więc baner niczego nie zasłania na stałe (WCAG 1.4.10, 2.4.11).
    function updateBannerHeight() {
        if (banner && !banner.hidden) {
            document.documentElement.style.setProperty('--consent-height', `${banner.offsetHeight}px`);
        }
    }

    if (banner && 'ResizeObserver' in window) {
        new ResizeObserver(updateBannerHeight).observe(banner);
    }

    function save(granted) {
        const previous = choice?.granted || {};
        const revoked = optional.filter((key) => previous[key] && !granted[key]);

        choice = { version: config.version, granted, at: new Date().toISOString() };
        writeChoice(choice);

        activateAll(optional.filter((key) => granted[key]));

        revoked.forEach((key) => {
            const category = config.categories.find((item) => item.key === key);
            // Najpierw sygnał dla działającego GA, żeby nie zapisał _ga
            // ponownie przed odświeżeniem, potem kasowanie ciasteczek.
            denyInGtag(key);
            removeCookies(category?.cookies);
        });

        hideBanner();

        // Już wykonanego skryptu nie da się cofnąć bez przeładowania, ale
        // nie przeładowujemy strony za plecami użytkownika (WCAG 3.2.2).
        announce(revoked.length > 0
            ? 'Zapisano ustawienia cookies. Wycofanie zgody zadziała w pełni po odświeżeniu strony.'
            : 'Zapisano ustawienia cookies.');
    }

    function grantAll() {
        return Object.fromEntries(optional.map((key) => [key, true]));
    }

    function grantNone() {
        return Object.fromEntries(optional.map((key) => [key, false]));
    }

    banner?.querySelector('[data-consent-accept]')?.addEventListener('click', () => save(grantAll()));
    banner?.querySelector('[data-consent-reject]')?.addEventListener('click', () => save(grantNone()));

    settingsToggle?.addEventListener('click', () => {
        const open = settings.hidden;

        if (open) {
            syncCheckboxes();
        }

        setSettingsOpen(open);
    });

    settings?.addEventListener('submit', (event) => {
        event.preventDefault();

        const granted = Object.fromEntries(optional.map((key) => [
            key,
            Boolean(settings.querySelector(`input[name="${key}"]`)?.checked),
        ]));

        save(granted);
    });

    // Escape zwija tylko panel ustawień i oddaje fokus przyciskowi.
    // Samego banera nie zamyka — brak wyboru to nie jest zgoda ani odmowa.
    banner?.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !settings || settings.hidden) {
            return;
        }

        event.stopPropagation();
        setSettingsOpen(false);
        settingsToggle.focus();
    });

    // Stały przycisk w stopce: wraca do ustawień w każdej chwili.
    document.querySelectorAll('[data-consent-manage]').forEach((button) => {
        button.hidden = false;
        button.addEventListener('click', () => {
            returnFocusTo = button;
            showBanner({ withSettings: true });
            settings?.querySelector('input[type="checkbox"]:not(:disabled)')?.focus();
        });
    });

    // Placeholder ramki (mapa): bez JS-a ma zwykły link do mapy,
    // ze skryptem dostaje też przycisk, który zgadza się na tę kategorię.
    document.querySelectorAll('[data-consent-placeholder]').forEach((placeholder) => {
        const key = placeholder.dataset.consentPlaceholder;

        if (!optional.includes(key)) {
            return;
        }

        // Przycisk najlepiej, żeby przyszedł w HTML-u z klasą js-only
        // (bez skoku układu). Gdy go nie ma, tworzymy go tutaj.
        let button = placeholder.querySelector('[data-consent-allow]');

        if (!button) {
            button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn btn--secondary';
            button.textContent = 'Wyświetl treść z zewnętrznego serwisu';
            placeholder.append(button);
        }

        button.addEventListener('click', () => {
            if (choice) {
                save({ ...choice.granted, [key]: true });
            } else {
                // Wyboru jeszcze nie było: ładujemy ramkę tylko na tę wizytę.
                // Zapisanie zgody oznaczałoby też odmowę pozostałych kategorii
                // w imieniu użytkownika, a baner ma zostać na miejscu.
                activate(key);
                announce('Załadowano zawartość zewnętrzną.');
            }

            // Fokus na ramkę, która właśnie zastąpiła placeholder.
            document.querySelector(`iframe[data-consent="${key}"]`)?.focus();
        });
    });

    if (choice) {
        activateAll(optional.filter((key) => choice.granted[key]));
    } else {
        showBanner();
    }
}
