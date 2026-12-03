{{-- Szkic układu bloku „Zachęta z przyciskiem".

     Rysowany w kodzie, nie zrzut ekranu: skaluje się bez rozmycia, waży
     tyle co nic i nie trzeba go odświeżać po każdej zmianie w layoucie.
     Kolory biorą się z motywu panelu (currentColor), więc szkic działa
     też w trybie ciemnym. --}}
<svg viewBox="0 0 160 100" role="img" aria-label="Zachęta z przyciskiem" class="cms-preview__svg">
    <rect x="8" y="24" width="144" height="52" rx="8" fill="currentColor" opacity="0.08" />
    <rect x="8" y="24" width="144" height="52" rx="8" fill="none" stroke="currentColor" stroke-width="1.5" />
    <rect x="22" y="40" width="54" height="7" rx="2" fill="currentColor" opacity="0.6" />
    <rect x="22" y="54" width="44" height="4" rx="2" fill="currentColor" opacity="0.35" />
    <rect x="104" y="44" width="34" height="12" rx="6" fill="currentColor" opacity="0.85" class="cms-preview__accent" />
</svg>
