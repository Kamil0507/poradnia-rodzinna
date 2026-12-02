{{--
    Znak graficzny Poradni: krzyż medyczny z sercem.

    Rysowany w kodzie, a nie wgrywany jako plik — logo nie jest treścią,
    którą prowadzi redakcja, i nie powinno dać się go podmienić z panelu.
    Dzięki temu skaluje się bez rozmycia i w trybie wysokiego kontrastu
    przyjmuje kolor tekstu (fill="currentColor").

    Ukryte przed czytnikami ekranu, bo zaraz obok jest nazwa serwisu —
    inaczej czytnik przeczytałby ją dwa razy.
--}}
<svg
    {{ $attributes->class(['logo-mark']) }}
    viewBox="0 0 44 40"
    fill="none"
    aria-hidden="true"
    focusable="false"
>
    <path
        d="M12 0h10v12h12v10H22v12H12V22H0V12h12z"
        fill="currentColor"
    />
    <path
        d="M30.6 18.3c2.4-2.7 6.7-2.4 8.8.3 2 2.7 1.5 6.6-1.1 8.8L30.6 34l-7.7-6.6c-2.6-2.2-3.1-6.1-1.1-8.8 2.1-2.7 6.4-3 8.8-.3z"
        fill="currentColor"
        opacity="0.5"
    />
</svg>
