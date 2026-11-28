@props([
    'image' => null,
    'sizes' => '100vw',
])

@if ($image)
    @php
        $srcset = $image->webpSrcset();
    @endphp

    {{--
        Obraz dekoracyjny ma alt="" (wymusza to ImageData) — czytnik ekranu
        go pomija. Obraz informacyjny ma ALT wymagany już w bibliotece mediów.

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
            loading="lazy"
            decoding="async"
            {{ $attributes->class(['image']) }}
        >
    </picture>
@endif
