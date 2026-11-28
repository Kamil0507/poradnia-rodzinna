@if ($site->analyticsId)
    {{--
        Administrator podaje wyłącznie IDENTYFIKATOR, a skrypt jest nasz.
        SiteSettings dodatkowo sprawdza format G-XXXXXXX, więc do atrybutu
        src nie da się wstawić niczego innego niż identyfikator GA4.

        Pole na wklejenie dowolnego fragmentu kodu byłoby najprostszą drogą
        do wstrzyknięcia JS-a w każdą podstronę — i dokładnie tego rodzaju
        furtki pozbywamy się, odchodząc od WordPressa.
    --}}
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $site->analyticsId }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', @json($site->analyticsId));
    </script>
@endif
