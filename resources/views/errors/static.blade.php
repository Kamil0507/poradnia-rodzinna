{{--
    Statyczna strona błędów 5xx (500, 503 i pozostałe).

    Nie korzysta z layoutu serwisu ani z niczego, co sięga do bazy: błąd
    500 bywa skutkiem właśnie padniętej bazy, a widok błędu, który sam
    rzuca wyjątek, kończy się angielską stroną awaryjną frameworka.
    Z tego samego powodu style są wpisane w plik, a nie pobierane przez
    Vite — strona ma się wyświetlić nawet przy rozsypanym buildzie.

    Kolory to tokeny marki z _tokens.scss (granat na bieli 12,8:1, bordo
    linków 11,2:1).

    Zmienne: $title (tytuł karty i nagłówek), $lead (zdanie wyjaśnienia).
--}}
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} — {{ config('app.name') }}</title>
    <style>
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; font-size: 1.125rem; line-height: 1.6; color: #17324d; background: #ffffff; }
        .skip-link { position: absolute; left: 1rem; top: -4rem; padding: .5rem 1rem; background: #17324d; color: #ffffff; }
        .skip-link:focus { top: 1rem; }
        header, main { max-width: 40rem; margin: 0 auto; padding: 1.5rem 1rem; }
        header { border-bottom: 1px solid #d5dbe1; }
        .site-name { margin: 0; font-weight: 700; font-size: 1.25rem; }
        h1 { font-size: 2rem; line-height: 1.2; margin: 1rem 0; }
        a { color: #761126; text-underline-offset: .15em; }
        a:focus-visible { outline: 3px solid #17324d; outline-offset: 2px; }
        li + li { margin-top: .5rem; }
    </style>
</head>
<body>
    <a class="skip-link" href="#main">Przejdź do treści</a>

    <header>
        <p class="site-name"><a href="{{ url('/') }}">{{ config('app.name') }}</a></p>
    </header>

    <main id="main">
        <h1>{{ $title }}</h1>

        <p>{{ $lead }}</p>

        <nav aria-labelledby="blad-odnosniki">
            <p id="blad-odnosniki">Możesz spróbować przejść do jednego z tych miejsc:</p>

            <ul>
                <li><a href="{{ url('/') }}">Strona główna</a></li>
                <li><a href="{{ url('/mapa-strony') }}">Mapa strony — spis wszystkich podstron</a></li>
                <li><a href="{{ url('/kontakt') }}">Kontakt z przychodnią</a></li>
            </ul>
        </nav>
    </main>
</body>
</html>
