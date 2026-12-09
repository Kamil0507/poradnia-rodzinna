/*
 * Odcisk źródeł frontendu, zapisywany obok zbudowanych plików.
 *
 * Serwer docelowy nie ma Node'a, więc public/build jedzie w repozytorium.
 * To rozwiązuje wdrożenie, ale otwiera nową dziurę: ktoś poprawia SCSS,
 * commituje i zapomina przebudować — a produkcja po cichu serwuje stary
 * arkusz. Nikt tego nie zauważy, bo nic się nie wywala.
 *
 * Ten plik zapisuje skrót z treści resources/scss i resources/js. Test
 * AssetsTest liczy go ponownie i porównuje, więc zapomniane przebudowanie
 * kończy się czerwonym testem, a nie zepsutym wyglądem u pacjenta.
 *
 * Algorytm musi być IDENTYCZNY po obu stronach — patrz AssetsTest::hash().
 */
import { createHash } from 'node:crypto';
import { readdirSync, readFileSync, statSync, writeFileSync } from 'node:fs';
import { join, relative, sep } from 'node:path';

const KATALOGI = ['resources/scss', 'resources/js'];
const WYNIK = 'public/build/.sources-sha';

function pliki(katalog) {
    const znalezione = [];

    for (const wpis of readdirSync(katalog)) {
        const sciezka = join(katalog, wpis);

        if (statSync(sciezka).isDirectory()) {
            znalezione.push(...pliki(sciezka));
        } else {
            znalezione.push(sciezka);
        }
    }

    return znalezione;
}

const wszystkie = KATALOGI.flatMap(pliki)
    // Ukośniki i kolejność muszą być takie same na Windowsie i na Linuksie.
    .map((p) => relative('.', p).split(sep).join('/'))
    .sort();

const hash = createHash('sha256');

for (const plik of wszystkie) {
    // CRLF leci do kosza: repozytorium trzyma LF (.gitattributes), ale
    // kopia robocza na Windowsie bywa z CRLF i skrót by się rozjechał.
    const tresc = readFileSync(plik, 'utf8').replace(/\r\n/g, '\n');

    hash.update(plik);
    hash.update('\n');
    hash.update(tresc);
    hash.update('\n');
}

const odcisk = hash.digest('hex');

writeFileSync(WYNIK, odcisk + '\n');

console.log('Odcisk źródeł: ' + odcisk.slice(0, 12) + '… (' + wszystkie.length + ' plików)');
