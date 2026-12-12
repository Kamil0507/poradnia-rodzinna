<?php

declare(strict_types=1);

namespace App\Cms\Library;

use App\Cms\Blocks\Block;
use App\Cms\Blocks\BlockContext;
use App\Cms\Blocks\BlockData;
use App\Cms\Fields\LinkField;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/**
 * Formularz kontaktowy jako konkretny blok, a nie generator formularzy.
 *
 * Pola są ustalone w kodzie, więc walidacja, anty-spam i powiadomienie
 * mogą być proste i przewidywalne. Jeżeli kiedyś klient naprawdę będzie
 * potrzebował dowolnych pól, zrobimy osobny Form Builder — ale dopóki
 * wystarcza „imię, e-mail, telefon, wiadomość”, nie ma po co.
 */
class ContactFormBlock extends Block
{
    /** Kotwica, pod którą wracamy po wysłaniu formularza. */
    public const ANCHOR = 'formularz';

    /**
     * Kotwica samego komunikatu po wysłaniu. Przeglądarka pomija autofocus,
     * gdy adres ma fragment, ale nawigacja do fragmentu przenosi fokus na
     * wskazany element (o ile ma tabindex) — i to on niesie komunikat
     * do czytnika ekranu.
     */
    public const RESULT_ANCHOR = 'formularz-wynik';

    public function type(): string
    {
        return 'contact-form';
    }

    public function label(): string
    {
        return 'Formularz kontaktowy';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedEnvelope;
    }

    /**
     * Jeden formularz na stronę: dzięki temu błędy walidacji wracają
     * jednoznacznie do właściwego bloku, bez kombinowania z osobnymi
     * workami błędów na instancję.
     */
    public function maxItems(): ?int
    {
        return 1;
    }

    public function fixedAnchor(): ?string
    {
        return self::ANCHOR;
    }

    public function group(): string
    {
        return 'Bloki uniwersalne';
    }

    public function schema(): array
    {
        return [
            TextInput::make('heading')
                ->label('Nagłówek')
                ->required()
                ->maxLength(140)
                ->columnSpanFull(),

            Textarea::make('lead')
                ->label('Tekst nad formularzem')
                ->rows(2)
                ->maxLength(320)
                ->columnSpanFull(),

            TextInput::make('button_label')
                ->label('Treść przycisku')
                ->default('Wyślij wiadomość')
                ->required()
                ->maxLength(60),

            TextInput::make('recipient')
                ->label('Adres odbiorcy')
                ->helperText('Puste = adres z konfiguracji serwisu.')
                ->email()
                ->maxLength(180),

            Textarea::make('success_message')
                ->label('Podziękowanie po wysłaniu')
                ->default('Dziękujemy za wiadomość. Odpowiemy w ciągu jednego dnia roboczego.')
                ->rows(2)
                ->maxLength(320)
                ->columnSpanFull(),

            Textarea::make('privacy_note')
                ->label('Informacja o przetwarzaniu danych (RODO)')
                ->helperText('Krótka klauzula nad przyciskiem wysyłki. Czytnik ekranu '
                    .'odczyta ją razem z przyciskiem. Puste = brak klauzuli.')
                ->placeholder('Administratorem danych jest … Dane podane w formularzu '
                    .'wykorzystamy wyłącznie do odpowiedzi na wiadomość.')
                ->rows(3)
                ->maxLength(600)
                ->columnSpanFull(),

            LinkField::make('privacy_link', 'Odnośnik do polityki prywatności (nieobowiązkowy)'),
        ];
    }

    public function itemLabel(array $state): ?string
    {
        return $state['heading'] ?? null;
    }

    public function data(BlockData $data, BlockContext $context): array
    {
        return [
            'heading' => $data->string('heading'),
            'lead' => $data->string('lead'),
            'buttonLabel' => $data->string('button_label', 'Wyślij wiadomość'),
            'successMessage' => $data->string(
                'success_message',
                'Dziękujemy za wiadomość.',
            ),
            'privacyNote' => $data->string('privacy_note'),
            'privacyLink' => $data->link('privacy_link'),
            'page' => $context->page,
            'level' => $context->headingLevel(),
        ];
    }
}
