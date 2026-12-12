{{--
    Skrypty ze slotu „Kod przed </body>” (panel: Ustawienia → Skrypty i zgody).

    Użycie w layoucie, tuż przed </body>:
        <x-cms::tracking-body :consent="$consent" />

    Zasada uśpienia jak w tracking-head.
--}}
@props(['consent'])

@foreach ($consent->bodyScripts as $script)
    {{ $script->html() }}
@endforeach
