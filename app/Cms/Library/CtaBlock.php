<?php

declare(strict_types=1);

namespace App\Cms\Library;

use App\Blocks\PhoneNumber;
use App\Cms\Blocks\Block;
use App\Cms\Blocks\BlockContext;
use App\Cms\Blocks\BlockData;
use App\Cms\Fields\LinkField;
use App\Cms\Library\Variants\PanelTone;
use App\Cms\Support\LinkData;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Support\Icons\Heroicon;

class CtaBlock extends Block
{
    public function type(): string
    {
        return 'cta';
    }

    public function label(): string
    {
        return 'Zachęta z przyciskiem';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedMegaphone;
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
                ->label('Tekst uzupełniający')
                ->rows(2)
                ->maxLength(240)
                ->columnSpanFull(),

            ToggleButtons::make('tone')
                ->label('Tło boksu')
                ->options(PanelTone::class)
                ->default(PanelTone::Light->value)
                ->inline()
                ->grouped()
                ->required()
                ->columnSpanFull(),

            LinkField::make('link', 'Przycisk', required: true),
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
            'link' => self::keepPhoneTogether($data->link('link')),
            'tone' => $data->enum('tone', PanelTone::class, PanelTone::Light),
            'level' => $context->headingLevel(),
        ];
    }

    /**
     * Numer telefonu w napisie przycisku nie łamie się w środku.
     *
     * Spacje wewnątrz numeru zamieniamy na twarde (U+00A0): napis
     * „Zadzwoń: 84 664 22 49” może zawinąć się przed numerem, ale nigdy
     * w „22 / 49”. Reszta napisu zawija się normalnie, więc długi przycisk
     * nie wychodzi poza ekran przy 320 px.
     */
    private static function keepPhoneTogether(?LinkData $link): ?LinkData
    {
        $phone = $link === null ? null : PhoneNumber::find($link->label);

        if ($link === null || $phone === null) {
            return $link;
        }

        return new LinkData(
            label: $phone->before.str_replace(' ', "\u{00A0}", $phone->number).$phone->after,
            href: $link->href,
            newTab: $link->newTab,
        );
    }
}
