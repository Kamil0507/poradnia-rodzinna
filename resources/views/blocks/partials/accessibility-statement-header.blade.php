{{--
    Nagłówek deklaracji w wyglądzie nagłówka podstrony (page-header):
    karta, tytuł h1 i wstęp jako tekst pod tytułem. Deklaracja jest jedynym
    blokiem swojej strony, więc bez tego zaczynałaby się gołym tytułem,
    inaczej niż każda inna podstrona.
--}}
<section class="page-header a11y-statement__header" aria-labelledby="{{ $headingId }}">
    <div class="container">
        <div class="page-header__panel">
            <div class="page-header__inner">
                <h1 id="{{ $headingId }}" class="heading page-header__heading">Deklaracja dostępności</h1>

                @include('blocks.partials.accessibility-statement-intro')
            </div>
        </div>
    </div>
</section>
