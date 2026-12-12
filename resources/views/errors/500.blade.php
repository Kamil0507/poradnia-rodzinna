{{-- Osobny plik mimo 5xx.blade.php: framework ma własne, angielskie widoki
     dla 401, 402, 403, 404, 419, 429, 500 i 503, które wygrywają z ogólnym
     4xx/5xx. Każdy z tych kodów musi mieć tu swój plik. --}}
@include('errors.static', [
    'title' => 'Wystąpił błąd serwera',
    'lead' => 'Coś poszło nie tak po naszej stronie. Przepraszamy — spróbuj ponownie za kilka minut.',
])
