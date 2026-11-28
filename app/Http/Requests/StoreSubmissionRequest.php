<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Closure;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Validator;

/**
 * Walidacja zgłoszenia z formularza kontaktowego.
 *
 * Anti-spam celowo bez captchy: captcha jest barierą dla czytników ekranu
 * i dla osób starszych, a na stronie firmowej z kilkoma zgłoszeniami
 * dziennie pułapka plus pomiar czasu załatwiają sprawę.
 */
final class StoreSubmissionRequest extends FormRequest
{
    /** Formularz kontaktowy jest publiczny z założenia. */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:180'],
            'phone' => ['nullable', 'string', 'max:40'],
            'message' => ['required', 'string', 'min:10', 'max:4000'],

            // Pułapka: pole ukryte przed człowiekiem, kuszące dla bota.
            'website' => ['present', 'prohibited'],

            'form_started_at' => ['required', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => 'imię i nazwisko',
            'email' => 'adres e-mail',
            'phone' => 'telefon',
            'message' => 'wiadomość',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'website.prohibited' => 'Nie udało się wysłać formularza. Odśwież stronę i spróbuj ponownie.',
            'form_started_at.required' => 'Formularz wygasł. Odśwież stronę i spróbuj ponownie.',
        ];
    }

    /** @return array<int, Closure> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('form_started_at')) {
                    return;
                }

                $elapsed = $this->secondsSinceFormOpened();

                if ($elapsed === null) {
                    $validator->errors()->add(
                        'form_started_at',
                        'Formularz wygasł. Odśwież stronę i spróbuj ponownie.',
                    );

                    return;
                }

                if ($elapsed < (int) config('cms.contact.min_seconds')) {
                    $validator->errors()->add(
                        'message',
                        'Formularz został wysłany zbyt szybko. Spróbuj ponownie.',
                    );

                    return;
                }

                if ($elapsed > (int) config('cms.contact.max_minutes') * 60) {
                    $validator->errors()->add(
                        'form_started_at',
                        'Formularz był otwarty zbyt długo. Odśwież stronę i wyślij ponownie.',
                    );
                }
            },
        ];
    }

    /** Ile sekund minęło od wyświetlenia formularza, albo null gdy znacznik jest nieczytelny. */
    private function secondsSinceFormOpened(): ?int
    {
        try {
            $openedAt = (int) Crypt::decryptString((string) $this->input('form_started_at'));
        } catch (DecryptException) {
            return null;
        }

        if ($openedAt <= 0) {
            return null;
        }

        return now()->getTimestamp() - $openedAt;
    }
}
