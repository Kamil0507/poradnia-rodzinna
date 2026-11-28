<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use App\Models\UserRole;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Konto')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Imię i nazwisko')
                            ->required()
                            ->maxLength(120),

                        TextInput::make('email')
                            ->label('E-mail')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(180),

                        TextInput::make('password')
                            ->label('Hasło')
                            ->password()
                            ->revealable()
                            ->helperText(fn (string $operation): string => $operation === 'edit'
                                ? 'Puste = bez zmiany hasła.'
                                : 'Minimum 12 znaków.')
                            ->minLength(12)
                            ->maxLength(255)
                            ->required(fn (string $operation): bool => $operation === 'create')
                            // Puste pole przy edycji nie może wyczyścić hasła.
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->dehydrateStateUsing(fn (string $state): string => Hash::make($state))
                            ->columnSpanFull(),
                    ]),

                Section::make('Uprawnienia')
                    ->schema([
                        ToggleButtons::make('role')
                            ->label('Rola')
                            ->options(UserRole::class)
                            ->default(UserRole::Editor->value)
                            ->inline()
                            ->grouped()
                            ->required()
                            ->helperText('Redaktor prowadzi treść. Administrator dodatkowo konfigurację i konta.')
                            // Nie da się odebrać uprawnień samemu sobie
                            // i zostawić panelu bez administratora.
                            ->disabled(fn (?User $record): bool => $record?->is(auth()->user()) ?? false),
                    ]),
            ]);
    }
}
