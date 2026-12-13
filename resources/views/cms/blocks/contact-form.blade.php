@php
    use App\Cms\Library\ContactFormBlock;

    $anchor = ContactFormBlock::ANCHOR;
    $sent = session('cms.contact.sent') === true;
@endphp

{{--
    Widok CORE bloku Formularz kontaktowy (cms::blocks.contact-form).

    Dostępność: każde pole ma <label>, błędy są powiązane z polem przez
    aria-describedby i aria-invalid, a nad formularzem jest podsumowanie
    błędów z role="alert" — czytnik ekranu ogłosi je od razu po powrocie.
--}}
<section class="section section--center contact-form" id="{{ $anchor }}" aria-labelledby="{{ $headingId }}">
    <div class="container contact-form__inner">
        <div class="section-head">
            <x-ui.heading :level="$level" :id="$headingId" class="contact-form__heading">{{ $heading }}</x-ui.heading>

            @if ($lead !== '')
                <p class="section-head__lead contact-form__lead">{{ $lead }}</p>
            @endif
        </div>

        <div class="card card--lg contact-form__card">
            @if ($sent)
                {{-- Komunikat pojawia się po przeładowaniu strony, a region
                     role="status" obecny od wczytania nie zawsze jest odczytywany.
                     Kontroler przekierowuje wprost na #formularz-wynik, więc
                     przeglądarka przewija do komunikatu i przenosi na niego
                     fokus (dzięki tabindex="-1"), a czytnik ekranu go odczytuje. --}}
                <p
                    class="contact-form__success"
                    id="{{ ContactFormBlock::RESULT_ANCHOR }}"
                    role="status"
                    tabindex="-1"
                >{{ $successMessage }}</p>
            @else
                @if ($errors->any())
                    @php
                        // Pola widoczne dla człowieka. Błąd pułapki albo znacznika
                        // czasu nie ma do czego prowadzić, więc zostaje samym tekstem.
                        $fieldIds = [
                            'name' => 'contact-name',
                            'email' => 'contact-email',
                            'phone' => 'contact-phone',
                            'message' => 'contact-message',
                        ];
                    @endphp

                    <div class="contact-form__errors" role="alert" tabindex="-1" autofocus>
                        <p>Nie udało się wysłać wiadomości. Popraw zaznaczone pola:</p>
                        <ul>
                            @foreach ($errors->getMessages() as $field => $messages)
                                @foreach ($messages as $error)
                                    <li>
                                        @isset($fieldIds[$field])
                                            <a href="#{{ $fieldIds[$field] }}">{{ $error }}</a>
                                        @else
                                            {{ $error }}
                                        @endisset
                                    </li>
                                @endforeach
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form
                    class="contact-form__form"
                    method="POST"
                    action="{{ route('cms.contact.store', ['page' => $page]) }}"
                >
                    @csrf

                    {{-- Pułapka na boty. Ukryta i wyjęta z kolejności fokusa,
                         więc człowiek jej nie zobaczy i nie wypełni. --}}
                    <div class="contact-form__trap" aria-hidden="true">
                        <label for="website">Nie wypełniaj tego pola</label>
                        <input id="website" type="text" name="website" value="" tabindex="-1" autocomplete="off">
                    </div>

                    <input type="hidden" name="form_started_at" value="{{ Crypt::encryptString((string) now()->getTimestamp()) }}">

                    {{-- Gwiazdka przy etykietach jest ukryta przed czytnikiem
                         (pole i tak ma required), ale widzący muszą wiedzieć,
                         co znaczy. --}}
                    <p class="contact-form__required-note">Pola oznaczone gwiazdką (*) są wymagane.</p>

                    <div class="contact-form__field">
                        <label for="contact-name">Imię i nazwisko <span aria-hidden="true">*</span></label>
                        <input
                            id="contact-name"
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            required
                            autocomplete="name"
                            @error('name') aria-invalid="true" aria-describedby="contact-name-error" @enderror
                        >
                        @error('name')
                            <p class="contact-form__error" id="contact-name-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="contact-form__field">
                        <label for="contact-email">Adres e-mail <span aria-hidden="true">*</span></label>
                        <input
                            id="contact-email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            required
                            autocomplete="email"
                            @error('email') aria-invalid="true" aria-describedby="contact-email-error" @enderror
                        >
                        @error('email')
                            <p class="contact-form__error" id="contact-email-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="contact-form__field">
                        <label for="contact-phone">Telefon <span class="contact-form__hint">(opcjonalnie)</span></label>
                        <input
                            id="contact-phone"
                            type="tel"
                            name="phone"
                            value="{{ old('phone') }}"
                            autocomplete="tel"
                            @error('phone') aria-invalid="true" aria-describedby="contact-phone-error" @enderror
                        >
                        @error('phone')
                            <p class="contact-form__error" id="contact-phone-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="contact-form__field">
                        <label for="contact-message">Wiadomość <span aria-hidden="true">*</span></label>
                        <textarea
                            id="contact-message"
                            name="message"
                            rows="6"
                            required
                            @error('message') aria-invalid="true" aria-describedby="contact-message-error" @enderror
                        >{{ old('message') }}</textarea>
                        @error('message')
                            <p class="contact-form__error" id="contact-message-error">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Klauzula informacyjna RODO. Powiązana z przyciskiem przez
                         aria-describedby, żeby czytnik ekranu powiedział ją tuż
                         przed wysłaniem, a nie tylko przy czytaniu całej strony. --}}
                    @if ($privacyNote !== '' || $privacyLink)
                        <p class="contact-form__privacy" id="contact-privacy">
                            {{ $privacyNote }}

                            @if ($privacyLink)
                                <a
                                    href="{{ $privacyLink->href }}"
                                    @if ($privacyLink->target())
                                        target="{{ $privacyLink->target() }}"
                                        rel="{{ $privacyLink->rel() }}"
                                    @endif
                                >{{ $privacyLink->label }}<x-ui.new-tab-hint :target="$privacyLink->target()" /></a>
                            @endif
                        </p>
                    @endif

                    <button
                        type="submit"
                        class="btn btn--primary"
                        @if ($privacyNote !== '' || $privacyLink) aria-describedby="contact-privacy" @endif
                    ><span class="btn__label">{{ $buttonLabel }}</span></button>
                </form>
            @endif
        </div>
    </div>
</section>
