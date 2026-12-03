{{-- Szkic układu bloku „Nagłówek podstrony".

     Rysowany w kodzie, nie zrzut ekranu: skaluje się bez rozmycia, waży
     tyle co nic i nie trzeba go odświeżać po każdej zmianie w layoucie.
     Kolory biorą się z motywu panelu (currentColor), więc szkic działa
     też w trybie ciemnym. --}}
<svg viewBox="0 0 160 100" role="img" aria-label="Nagłówek podstrony" class="cms-preview__svg">
    <rect x="10" y="4" width="34" height="3" rx="1.5" fill="currentColor" opacity="0.25" />
    <rect x="6" y="12" width="148" height="84" rx="10" fill="currentColor" opacity="0.08" />
    <rect x="16" y="22" width="16" height="3" rx="1.5" fill="currentColor" opacity="0.85" class="cms-preview__accent" />
    <rect x="16" y="31" width="62" height="9" rx="2" fill="currentColor" opacity="0.65" />
    <rect x="16" y="46" width="56" height="4" rx="2" fill="currentColor" opacity="0.35" />
    <rect x="16" y="55" width="44" height="4" rx="2" fill="currentColor" opacity="0.35" />
    <rect x="16" y="66" width="22" height="8" rx="4" fill="#ffffff" />
    <rect x="42" y="66" width="30" height="8" rx="4" fill="#ffffff" />
    <rect x="16" y="80" width="34" height="9" rx="4.5" fill="currentColor" opacity="0.85" class="cms-preview__accent" />
    <rect x="54" y="80" width="28" height="9" rx="4.5" fill="none" stroke="currentColor" stroke-width="1.2" />

    {{-- Opcjonalny diagram po prawej. --}}
    <circle cx="118" cy="54" r="30" fill="none" stroke="currentColor" stroke-width="1.2" stroke-dasharray="3 3" opacity="0.5" />
    <circle cx="118" cy="54" r="13" fill="currentColor" opacity="0.85" class="cms-preview__accent" />
    <circle cx="118" cy="24" r="6" fill="#ffffff" stroke="currentColor" stroke-width="1" />
    <circle cx="146" cy="45" r="6" fill="#ffffff" stroke="currentColor" stroke-width="1" />
    <circle cx="136" cy="78" r="6" fill="#ffffff" stroke="currentColor" stroke-width="1" />
    <circle cx="100" cy="78" r="6" fill="#ffffff" stroke="currentColor" stroke-width="1" />
    <circle cx="90" cy="45" r="6" fill="#ffffff" stroke="currentColor" stroke-width="1" />
</svg>
