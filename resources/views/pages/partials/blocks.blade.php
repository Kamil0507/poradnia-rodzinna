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
