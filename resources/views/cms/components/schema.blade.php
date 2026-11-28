{{--
    JSON-LD kodujemy z JSON_HEX_TAG, więc znak < zamienia się w <
    i treść wpisana w panelu nie jest w stanie zamknąć znacznika script
    ani wstrzyknąć kodu. To jedyne miejsce w szablonach, gdzie dane
    z bazy trafiają do wnętrza <script>.
--}}
<script type="application/ld+json">
{!! json_encode(
    $graph,
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT,
) !!}
</script>
