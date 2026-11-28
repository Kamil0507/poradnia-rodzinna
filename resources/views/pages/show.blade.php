<x-layouts.app :page="$page" :preview="$preview ?? false" :blocks="$blocks">
    {{--
        Cały frontend CMS-a w trzech linijkach.

        Zero @if ($block['type'] === 'hero'). Renderer już rozstrzygnął,
        który widok obsługuje dany typ (z kaskadą projekt → core),
        i przygotował gotowe zmienne.
    --}}
    @foreach ($blocks as $block)
        @include($block->view, $block->data)
    @endforeach
</x-layouts.app>
