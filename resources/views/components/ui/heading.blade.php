@props([
    'level' => 'h2',
])

@php
    // Whitelista na poziomie komponentu — nawet gdyby ktoś przekazał
    // cokolwiek innego, do HTML nie trafi dowolny tag.
    $tag = in_array($level, ['h1', 'h2', 'h3', 'h4'], true) ? $level : 'h2';
@endphp

<{{ $tag }} {{ $attributes->class(['heading']) }}>{{ $slot }}</{{ $tag }}>
