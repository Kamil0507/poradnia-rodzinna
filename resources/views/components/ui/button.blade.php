@props([
    'link' => null,
    'variant' => 'primary',
])

@if ($link)
    @php
        $variant = in_array($variant, ['primary', 'secondary'], true) ? $variant : 'primary';
    @endphp

    {{-- href jest już przefiltrowany whitelistą schematów w LinkResolver.
         Nowa karta jest zapowiadana czytnikowi ekranu — inaczej osoba
         niewidoma traci przycisk „Wstecz" i nie wie dlaczego. --}}
    <a
        href="{{ $link->href }}"
        @if ($link->target())
            target="{{ $link->target() }}"
            rel="{{ $link->rel() }}"
        @endif
        {{ $attributes->class(['btn', 'btn--'.$variant]) }}
    >{{-- Napis w <span>, żeby mógł się zwęzić (min-width: 0): goły tekst w
         inline-flex jest anonimowym elementem o minimum = najdłuższe słowo,
         więc długi e-mail czy URL wylewałby się z przycisku. --}}<span class="btn__label">{{ $link->label }}<x-ui.new-tab-hint :target="$link->target()" /></span></a>
@endif
