@props(['target' => null])
{{-- Dopisek dla czytnika ekranu przy odnośniku otwieranym w nowej karcie.
     Bez tej informacji osoba niewidoma traci przycisk „Wstecz" i nie wie
     dlaczego. Jedno źródło tekstu i jeden warunek dla całego serwisu. --}}
@if ($target === '_blank')<span class="sr-only"> (otwiera się w nowej karcie)</span>@endif