@props([
    // Tekst alternatywny. Logo zawiera nazwę Poradni, więc alt ją powtarza:
    // w linku do strony głównej to jedyna nazwa tego linku.
    'alt' => '',
])

{{--
    Oryginalne logo Poradni (krzyż z sercem i napis), wyciągnięte z pliku
    logo.pdf od Zamawiającego (20.12.2026). Plik w public/images, nie
    w bibliotece mediów: logo nie jest treścią prowadzoną przez redakcję.
    width/height to proporcje pliku, rozmiar na stronie daje CSS.
--}}
<img
    src="{{ asset('images/logo-poradnia-rodzinna.png') }}"
    width="720"
    height="249"
    alt="{{ $alt }}"
    decoding="async"
    {{ $attributes->class(['logo']) }}
>
