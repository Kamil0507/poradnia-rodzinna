<?php

declare(strict_types=1);

namespace App\Cms\Media;

use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Tabela biblioteki mediów używana w pickerze wewnątrz bloków.
 *
 * Osobna od tabeli zasobu w panelu, bo tamta jest listą do zarządzania
 * (edycja, usuwanie), a ta służy tylko do wybrania pliku — i, w przeciwieństwie
 * do tabeli zasobu, musi sama dostarczyć zapytanie.
 */
final class MediaLibraryTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->query(MediaItem::query()->with('media'))
            ->columns([
                SpatieMediaLibraryImageColumn::make('file')
                    ->label('Podgląd')
                    ->collection(MediaItem::COLLECTION)
                    ->conversion('thumb')
                    ->imageHeight(56),

                TextColumn::make('title')
                    ->label('Nazwa')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('alt')
                    ->label('ALT')
                    ->limit(50)
                    ->placeholder('— brak —')
                    ->color(fn (?string $state): string => blank($state) ? 'danger' : 'gray'),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
