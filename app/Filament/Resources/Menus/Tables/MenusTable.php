<?php

declare(strict_types=1);

namespace App\Filament\Resources\Menus\Tables;

use App\Cms\Menus\Menu;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MenusTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nazwa')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('handle')
                    ->label('Identyfikator')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('items')
                    ->label('Pozycje')
                    ->state(fn (Menu $record): int => self::countItems($record->items ?? []))
                    ->alignCenter(),

                TextColumn::make('updated_at')
                    ->label('Zmieniono')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('name');
    }

    /** @param array<array-key, mixed> $items */
    private static function countItems(array $items): int
    {
        $count = 0;

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $count++;
            $count += self::countItems((array) ($item['children'] ?? []));
        }

        return $count;
    }
}
