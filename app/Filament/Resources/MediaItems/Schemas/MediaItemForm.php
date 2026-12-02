<?php

declare(strict_types=1);

namespace App\Filament\Resources\MediaItems\Schemas;

use App\Cms\Media\MediaItem;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MediaItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Plik')
                    ->description('Przeciągnij zdjęcie na pole albo kliknij i wybierz je z dysku. '
                        .'Nie trzeba go wcześniej zmniejszać — zrobimy to sami.')
                    ->schema([
                        SpatieMediaLibraryFileUpload::make('file')
                            ->hiddenLabel()
                            ->collection(MediaItem::COLLECTION)
                            ->disk((string) config('cms.media.disk'))
                            ->image()
                            ->imageEditor()
                            // Bezpieczeństwo: whitelista MIME i limit rozmiaru
                            // pilnowane po stronie serwera. Nazwy plików
                            // zostają losowe — bez preserveFilenames().
                            ->acceptedFileTypes((array) config('cms.media.accepted'))
                            ->maxSize((int) config('cms.media.max_size'))
                            ->required()
                            ->columnSpanFull(),
                    ]),

                Section::make('Opis')
                    ->description('Dwa różne opisy: jeden dla Ciebie, żeby odnaleźć plik, '
                        .'drugi dla osób, które zdjęcia nie zobaczą.')
                    ->columns(1)
                    ->schema([
                        TextInput::make('title')
                            ->label('Nazwa dla Ciebie')
                            ->helperText('Po tym będziesz szukać pliku na liście. '
                                .'Na stronę nie trafia, więc może być robocza: '
                                .'„Budynek Petera 3 – wiosna 2026".')
                            ->required()
                            ->maxLength(160),

                        TextInput::make('alt')
                            ->label('Co widać na zdjęciu')
                            ->helperText('Jedno zdanie dla osób niewidomych i dla Google. '
                                .'Opisz treść, nie plik: „Rejestracja przychodni z ladą i poczekalnią", '
                                .'a nie „zdjęcie 1". Ten opis idzie z plikiem wszędzie, '
                                .'gdzie go wstawisz.')
                            ->required()
                            ->maxLength(180),

                        TextInput::make('caption')
                            ->label('Podpis pod zdjęciem (nieobowiązkowy)')
                            ->helperText('Widoczny tekst pod fotografią, jeśli blok go pokazuje.')
                            ->maxLength(240),
                    ]),
            ]);
    }
}
