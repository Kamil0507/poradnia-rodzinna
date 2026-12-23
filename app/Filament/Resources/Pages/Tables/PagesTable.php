<?php

declare(strict_types=1);

namespace App\Filament\Resources\Pages\Tables;

use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Js;

class PagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Tytuł')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('slug')
                    ->label('Adres')
                    ->formatStateUsing(fn (string $state): string => '/'.$state)
                    ->searchable()
                    ->color('gray'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),

                // Od razu widać, która strona ma zmiany czekające
                // na publikację — bez wchodzenia w edycję.
                TextColumn::make('draft_state')
                    ->label('Publikacja')
                    ->state(fn (Page $record): string => $record->hasUnpublishedChanges()
                        ? 'Szkic zmian'
                        : 'Aktualna')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Szkic zmian'
                        ? 'warning'
                        : 'success'),

                TextColumn::make('content')
                    ->label('Bloki')
                    ->state(fn (Page $record): int => count($record->content ?? []))
                    ->alignCenter(),

                TextColumn::make('updated_at')
                    ->label('Zmieniono')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(PageStatus::class),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Zobacz stronę')
                    ->icon('heroicon-m-arrow-top-right-on-square')
                    ->url(fn (Page $record): string => $record->url())
                    ->openUrlInNewTab()
                    ->visible(fn (Page $record): bool => $record->status === PageStatus::Published),

                Action::make('preview')
                    ->label('Podgląd szkicu')
                    ->icon('heroicon-m-eye')
                    ->url(fn (Page $record): string => $record->previewUrl())
                    ->openUrlInNewTab(),

                // Link do szkicu dla kogoś bez konta (ważny jak zwykły podgląd).
                Action::make('copyPreview')
                    ->label('Kopiuj link do podglądu')
                    ->icon('heroicon-m-link')
                    ->alpineClickHandler(fn (Page $record): string => 'navigator.clipboard.writeText('
                        .Js::from($record->previewUrl())
                        .'); $tooltip('.Js::from('Skopiowano link').', { timeout: 2000 })'),

                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('updated_at', 'desc');
    }
}
