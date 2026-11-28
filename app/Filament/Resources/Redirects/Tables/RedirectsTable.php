<?php

declare(strict_types=1);

namespace App\Filament\Resources\Redirects\Tables;

use App\Cms\Redirects\Redirect;
use App\Cms\Redirects\RedirectTarget;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class RedirectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('from_path')
                    ->label('Stary adres')
                    ->formatStateUsing(fn (string $state): string => '/'.$state)
                    ->searchable()
                    ->sortable(),

                TextColumn::make('target')
                    ->label('Dokąd')
                    ->state(fn (Redirect $record): string => $record->target_type === RedirectTarget::Page
                        ? '/'.($record->targetPage?->slug ?? '—')
                        : (string) $record->target_url)
                    ->color('gray'),

                TextColumn::make('status_code')
                    ->label('Kod')
                    ->badge()
                    ->color(fn (int $state): string => $state === 301 ? 'success' : 'warning'),

                IconColumn::make('is_active')
                    ->label('Włączone')
                    ->boolean(),

                TextColumn::make('hits')
                    ->label('Użycia')
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('last_hit_at')
                    ->label('Ostatnio')
                    ->dateTime('d.m.Y H:i')
                    ->placeholder('— nigdy —')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status_code')
                    ->label('Kod')
                    ->options([301 => '301', 302 => '302']),

                TernaryFilter::make('is_active')
                    ->label('Włączone'),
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
