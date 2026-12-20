<?php

declare(strict_types=1);

namespace App\Blocks;

use App\Cms\Blocks\Block;
use App\Cms\Blocks\BlockContext;
use App\Cms\Blocks\BlockData;
use App\Cms\Fields\LinkField;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Support\Icons\Heroicon;

/**
 * Karty placówek POZ.
 *
 * Numer telefonu jest tu osobnym polem, a nie linkiem: na makiecie to
 * przycisk z ikoną słuchawki, a adres `tel:` składamy sami. Redakcja
 * wpisuje numer w czytelnej postaci, a odnośnik w postaci tel:+48…
 * buduje PhoneNumber::telHref().
 */
final class LocationsBlock extends Block
{
    public function type(): string
    {
        return 'locations';
    }

    public function label(): string
    {
        return 'Placówki POZ';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedMapPin;
    }

    public function group(): string
    {
        return 'Bloki Poradni';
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
                ->label('Tekst pod nagłówkiem')
                ->rows(2)
                ->maxLength(300)
                ->columnSpanFull(),

            TextInput::make('badge_label')
                ->label('Napis na plakietce placówki głównej')
                ->helperText('Pokazuje się przy placówce zaznaczonej jako główna. '
                    .'Puste = „Siedziba główna".')
                ->maxLength(40)
                ->columnSpanFull(),

            TextInput::make('branch_badge_label')
                ->label('Napis na plakietce pozostałych placówek')
                ->helperText('Np. „Filia”. Puste = bez plakietki.')
                ->maxLength(40)
                ->columnSpanFull(),

            Repeater::make('items')
                ->label('Placówki')
                ->addActionLabel('Dodaj placówkę')
                ->grid(2)
                ->itemLabel(fn (array $state): ?string => $state['name'] ?? null)
                ->collapsible()
                ->collapsed()
                ->reorderableWithDragAndDrop()
                ->minItems(1)
                ->defaultItems(1)
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label('Miejscowość')
                        ->required()
                        ->maxLength(80),

                    Toggle::make('primary')
                        ->label('Siedziba główna')
                        ->default(false),

                    Textarea::make('address')
                        ->label('Adres')
                        ->rows(2)
                        ->required()
                        ->maxLength(160)
                        ->columnSpanFull(),

                    TextInput::make('phone')
                        ->label('Telefon')
                        ->tel()
                        ->required()
                        ->maxLength(40),

                    TextInput::make('phone_alt')
                        ->label('Drugi telefon')
                        ->tel()
                        ->maxLength(40),

                    LinkField::make('map', 'Odnośnik do mapy'),
                ])
                ->columnSpanFull(),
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
            'badgeLabel' => $data->string('badge_label', 'Siedziba główna'),
            'branchBadgeLabel' => $data->string('branch_badge_label'),
            'items' => $data->items('items')
                ->map(fn (BlockData $item): array => [
                    'name' => $item->string('name'),
                    'primary' => $item->bool('primary'),
                    'address' => $item->string('address'),
                    'phone' => $item->string('phone'),
                    'phoneHref' => PhoneNumber::telHref($item->string('phone')),
                    'phoneAlt' => $item->string('phone_alt'),
                    'phoneAltHref' => PhoneNumber::telHref($item->string('phone_alt')),
                    'map' => $item->link('map'),
                ])
                ->map(fn (array $item): array => [
                    ...$item,
                    'mapNeedsName' => $item['map'] !== null
                        && ! str_contains(mb_strtolower($item['map']->label), mb_strtolower($item['name'])),
                ])
                ->filter(fn (array $item): bool => $item['name'] !== '')
                ->values(),
            'level' => $context->headingLevel(),
            'cardLevel' => $context->subHeadingLevel(),
        ];
    }
}
