<?php

declare(strict_types=1);

namespace App\Filament\Resources\Redirects\Schemas;

use App\Cms\Pages\Page;
use App\Cms\Redirects\Redirect;
use App\Cms\Redirects\RedirectTarget;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class RedirectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Przekierowanie')
                    ->columns(2)
                    ->schema([
                        TextInput::make('from_path')
                            ->label('Stary adres')
                            ->prefix(url('/').'/')
                            ->helperText('Sama ścieżka, np. oferta/strony-www. Bez domeny i bez parametrów.')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->formatStateUsing(fn (?string $state): string => Redirect::normalize($state))
                            ->dehydrateStateUsing(fn (?string $state): string => Redirect::normalize($state))
                            ->columnSpanFull(),

                        ToggleButtons::make('target_type')
                            ->label('Dokąd')
                            ->options(RedirectTarget::class)
                            ->default(RedirectTarget::Page->value)
                            ->inline()
                            ->grouped()
                            ->live()
                            ->required()
                            ->columnSpanFull(),

                        Select::make('target_page_id')
                            ->label('Strona')
                            ->options(fn (): array => Page::query()
                                ->orderBy('title')
                                ->pluck('title', 'id')
                                ->all())
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->visible(fn (Get $get): bool => self::isTarget($get, RedirectTarget::Page))
                            ->required(fn (Get $get): bool => self::isTarget($get, RedirectTarget::Page)),

                        TextInput::make('target_url')
                            ->label('Adres')
                            ->placeholder('https://…')
                            ->helperText('Dozwolone: https://, http://, /sciezka.')
                            ->maxLength(2048)
                            ->visible(fn (Get $get): bool => self::isTarget($get, RedirectTarget::Url))
                            ->required(fn (Get $get): bool => self::isTarget($get, RedirectTarget::Url)),

                        ToggleButtons::make('status_code')
                            ->label('Rodzaj')
                            ->options([
                                301 => '301 — na stałe',
                                302 => '302 — tymczasowo',
                            ])
                            ->default(301)
                            ->inline()
                            ->grouped()
                            ->helperText('301 przenosi pozycję w wyszukiwarce. 302 zostawia ją przy starym adresie.')
                            ->required(),

                        Toggle::make('is_active')
                            ->label('Włączone')
                            ->default(true),
                    ]),
            ]);
    }

    /**
     * Pole z ->options(Enum::class) zwraca z $get() instancję enuma,
     * nie string — porównanie musi obsłużyć oba przypadki.
     */
    private static function isTarget(Get $get, RedirectTarget $target): bool
    {
        $value = $get('target_type');

        return $value instanceof RedirectTarget
            ? $value === $target
            : $value === $target->value;
    }
}
