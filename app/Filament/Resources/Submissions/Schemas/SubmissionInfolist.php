<?php

declare(strict_types=1);

namespace App\Filament\Resources\Submissions\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SubmissionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Nadawca')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('name')->label('Imię i nazwisko'),
                        TextEntry::make('email')->label('E-mail')->copyable(),
                        TextEntry::make('phone')->label('Telefon')->placeholder('—')->copyable(),
                    ]),

                Section::make('Wiadomość')
                    ->schema([
                        TextEntry::make('message')
                            ->hiddenLabel()
                            ->columnSpanFull(),
                    ]),

                Section::make('Szczegóły')
                    ->columns(3)
                    ->collapsed()
                    ->schema([
                        TextEntry::make('page.title')->label('Ze strony')->placeholder('—'),
                        TextEntry::make('ip')->label('Adres IP')->placeholder('—'),
                        TextEntry::make('created_at')->label('Odebrano')->dateTime('d.m.Y H:i'),
                    ]),
            ]);
    }
}
