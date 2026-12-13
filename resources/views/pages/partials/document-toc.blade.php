{{--
    Spis treści strony dokumentu: $outline z DocumentPage (id + tytuł).

    Dwie wersje tej samej listy: na telefonie zwijana (<details>) nad
    treścią, na szerokim ekranie przyklejona w kolumnie po prawej.
    Widoczna jest zawsze tylko jedna — druga ma display: none, więc
    czytnik ekranu nie słyszy spisu dwa razy. Każda to nawigacja
    z własną nazwą („Na tej stronie”).
--}}
@php($tocId = App\Blocks\DocumentPage::TOC_HEADING_ID)

<details class="toc toc--compact">
    <summary class="toc__summary">Na tej stronie</summary>

    <nav class="toc__nav" aria-labelledby="{{ $tocId }}-mobile">
        <p id="{{ $tocId }}-mobile" class="sr-only">Na tej stronie</p>
        @include('pages.partials.document-toc-list')
    </nav>
</details>

<nav class="toc toc--sticky" aria-labelledby="{{ $tocId }}">
    <p id="{{ $tocId }}" class="toc__title">Na tej stronie</p>
    @include('pages.partials.document-toc-list')
</nav>
