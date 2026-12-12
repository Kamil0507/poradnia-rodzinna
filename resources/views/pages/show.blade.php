<x-layouts.app :page="$page" :preview="$preview ?? false" :blocks="$blocks">
    {{--
        Cały frontend CMS-a w trzech linijkach.

        Zero @if ($block['type'] === 'hero'). Renderer już rozstrzygnął,
        który widok obsługuje dany typ (z kaskadą projekt → core),
        i przygotował gotowe zmienne.
    --}}
    @foreach ($blocks as $block)
        @if ($block->anchor === null)
            @include($block->view, $block->data)
        @else
            {{-- Kotwica od redakcji trafia do <section> bloku centralnie,
                 bez dopisywania jej w każdym widoku. Wynik widoku jest już
                 bezpiecznym HTML-em, a kotwica przeszła walidację. --}}
            {!! App\Cms\Blocks\BlockAnchor::apply(view($block->view, $block->data)->render(), $block->anchor) !!}
        @endif
    @endforeach
</x-layouts.app>
