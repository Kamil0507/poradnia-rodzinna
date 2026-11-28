<?php

declare(strict_types=1);

namespace App\Filament\Resources\MediaItems\Tables;

use App\Cms\Media\MediaItem;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MediaItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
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
                    ->searchable()
                    ->limit(60)
                    ->placeholder('— brak —')
                    ->color(fn (?string $state): string => blank($state) ? 'danger' : 'gray'),

                TextColumn::make('created_at')
                    ->label('Dodano')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
