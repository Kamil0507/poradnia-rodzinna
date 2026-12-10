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
<section class="contact-form" id="{{ $anchor }}" aria-labelledby="{{ $headingId }}">
    <div class="container contact-form__inner">
        <x-ui.heading :level="$level" :id="$headingId" class="contact-form__heading">{{ $heading }}</x-ui.heading>

        @if ($lead !== '')
            <p class="contact-form__lead">{{ $lead }}</p>
        @endif

        @if ($sent)
            <p class="contact-form__success" role="status">{{ $successMessage }}</p>
        @else
            @if ($errors->any())
                <div class="contact-form__errors" role="alert">
                    <p>Nie udało się wysłać wiadomości. Popraw zaznaczone pola:</p>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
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

                <button type="submit" class="btn btn--primary">{{ $buttonLabel }}</button>
            </form>
        @endif
    </div>
</section>
