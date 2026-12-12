{{--
    Skrypty ze slotu „Kod w <head>” (panel: Ustawienia → Skrypty i zgody).

    Użycie w layoucie, tuż przed </head>:
        <x-cms::tracking-head :consent="$consent" />

    Kod kategorii „niezbędne” wychodzi tak, jak go wklejono. Pozostałe
    wpisy wychodzą uśpione (type="text/plain", data-src) z atrybutem
    data-consent="<kategoria>" i budzi je skrypt banera po zgodzie.
--}}
@props(['consent'])

@foreach ($consent->headScripts as $script)
    {{ $script->html() }}
@endforeach
