<x-layouts.app :page="$page" :preview="$preview ?? false" :blocks="$blocks">
    {{--
        Cały frontend CMS-a w kilku linijkach.

        Zero @if ($block['type'] === 'hero'). Renderer już rozstrzygnął,
        który widok obsługuje dany typ (z kaskadą projekt → core),
        i przygotował gotowe zmienne.

        Strona dokumentu (deklaracja, polityka, RODO…) dostaje układ
        dokumentu: nagłówek strony na całą szerokość, pod nim kolumna tekstu
        i spis treści „Na tej stronie”. Rozstrzyga o tym DocumentPage.
    --}}
    @php($document = App\Blocks\DocumentPage::from($blocks))

    @if ($document === null)
        @include('pages.partials.blocks', ['blocks' => $blocks])
    @else
        @include('pages.partials.blocks', ['blocks' => $document->header])

        <div @class(['document', 'document--with-toc' => $document->hasOutline()])>
            <div class="container document__layout">
                @if ($document->hasOutline())
                    @include('pages.partials.document-toc', ['outline' => $document->outline])
                @endif

                <div class="document__content">
                    @include('pages.partials.blocks', ['blocks' => $document->body])
                </div>
            </div>
        </div>
    @endif
</x-layouts.app>
