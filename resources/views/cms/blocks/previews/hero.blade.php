{{-- Szkic układu bloku „Baner powitalny".

     Rysowany w kodzie, nie zrzut ekranu: skaluje się bez rozmycia, waży
     tyle co nic i nie trzeba go odświeżać po każdej zmianie w layoucie.
     Kolory biorą się z motywu panelu (currentColor), więc szkic działa
     też w trybie ciemnym. --}}
<svg viewBox="0 0 160 100" role="img" aria-label="Baner powitalny" class="cms-preview__svg">
    <rect x="4" y="4" width="152" height="92" rx="6" fill="none" stroke="currentColor" stroke-width="1.5" />
    <rect x="86" y="4" width="70" height="92" rx="6" fill="currentColor" opacity="0.12" />
    <rect x="16" y="24" width="26" height="3" rx="2" fill="currentColor" opacity="0.7" />
    <rect x="16" y="34" width="58" height="8" rx="2" fill="currentColor" opacity="0.6" />
    <rect x="16" y="48" width="44" height="8" rx="2" fill="currentColor" opacity="0.6" />
    <rect x="16" y="64" width="54" height="4" rx="2" fill="currentColor" opacity="0.35" />
    <rect x="16" y="76" width="34" height="10" rx="5" fill="currentColor" opacity="0.85" class="cms-preview__accent" />
    <rect x="56" y="76" width="30" height="10" rx="5" fill="none" stroke="currentColor" stroke-width="1.5" />
</svg>
