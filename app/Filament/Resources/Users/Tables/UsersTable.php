<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use App\Models\UserRole;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Imię i nazwisko')
                    ->description(fn (User $record): string => $record->email)
                    ->searchable(['name', 'email'])
                    ->sortable(),

                TextColumn::make('role')
                    ->label('Rola')
                    ->badge(),

                IconColumn::make('app_authentication_secret')
                    ->label('2FA')
                    ->state(fn (User $record): bool => filled($record->getAppAuthenticationSecret()))
                    ->boolean()
                    ->trueColor('success')
                    ->falseColor('warning')
                    ->tooltip(fn (User $record): string => filled($record->getAppAuthenticationSecret())
                        ? 'Logowanie dwuskładnikowe włączone'
                        : 'Konto bez drugiego składnika'),

                TextColumn::make('created_at')
                    ->label('Dodano')
                    ->dateTime('d.m.Y')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->label('Rola')
                    ->options(UserRole::class),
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
}
