<?php

declare(strict_types=1);

namespace App\Filament\Resources\Submissions\Tables;

use App\Cms\Forms\Submission;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SubmissionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('Data')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),

                TextColumn::make('name')
                    ->label('Od')
                    ->description(fn (Submission $record): string => $record->email)
                    ->searchable(['name', 'email'])
                    // Nieprzeczytane wyróżnione, żeby nic nie przepadło.
                    ->weight(fn (Submission $record): ?string => $record->isRead() ? null : 'bold'),

                TextColumn::make('phone')
                    ->label('Telefon')
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('message')
                    ->label('Wiadomość')
                    ->limit(60)
                    ->wrap(),

                TextColumn::make('page.title')
                    ->label('Ze strony')
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->filters([
                TernaryFilter::make('read_at')
                    ->label('Przeczytane')
                    ->nullable()
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNotNull('read_at'),
                        false: fn (Builder $query): Builder => $query->whereNull('read_at'),
                        blank: fn (Builder $query): Builder => $query,
                    ),
            ])
            ->recordActions([
                ViewAction::make(),

                Action::make('markAsRead')
                    ->label('Oznacz jako przeczytane')
                    ->icon('heroicon-m-check')
                    ->visible(fn (Submission $record): bool => ! $record->isRead())
                    ->action(fn (Submission $record) => $record->markAsRead()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
