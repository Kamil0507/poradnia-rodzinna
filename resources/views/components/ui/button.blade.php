@props([
    'link' => null,
    'variant' => 'primary',
])

@if ($link)
    @php
        $variant = in_array($variant, ['primary', 'secondary'], true) ? $variant : 'primary';
    @endphp

    {{-- href jest już przefiltrowany whitelistą schematów w LinkResolver. --}}
    <a
        href="{{ $link->href }}"
        @if ($link->target())
            target="{{ $link->target() }}"
            rel="{{ $link->rel() }}"
        @endif
        {{ $attributes->class(['btn', 'btn--'.$variant]) }}
    >{{ $link->label }}</a>
@endif
