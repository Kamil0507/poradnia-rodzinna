@props([
    'image' => null,
    'sizes' => '100vw',
    // Obraz w pierwszym ekranie (LCP) przekazuje 'eager' — razem
    // z fetchpriority="high" w atrybutach.
    'loading' => 'lazy',
])

@if ($image)
    @php
        $srcset = $image->webpSrcset();
    @endphp

    {{--
        Obraz dekoracyjny ma alt="" (wymusza to ImageData) — czytnik ekranu
        go pomija. Obraz informacyjny ma ALT wymagany już w bibliotece mediów.
        Atrybut alt jest zawsze wypisany i nie da się go nadpisać z wywołania
        — jedynym źródłem opisu jest ImageData.

        width/height pochodzą z pliku i są tu po to, żeby przeglądarka znała
        proporcje przed pobraniem obrazu i strona nie skakała (CLS).
    --}}
    <picture>
        @if ($srcset)
            <source type="image/webp" srcset="{{ $srcset }}" sizes="{{ $sizes }}">
        @endif

        <img
            src="{{ $image->url }}"
            alt="{{ $image->alt }}"
            @if ($image->width) width="{{ $image->width }}" @endif
            @if ($image->height) height="{{ $image->height }}" @endif
            loading="{{ $loading === 'eager' ? 'eager' : 'lazy' }}"
            decoding="async"
            {{ $attributes->except(['alt', 'src'])->class(['image']) }}
        >
    </picture>
@endif
