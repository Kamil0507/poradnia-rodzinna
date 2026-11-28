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
                    ->columns(1)
                    ->schema([
                        TextInput::make('title')
                            ->label('Nazwa w bibliotece')
                            ->helperText('Po tym szukasz pliku. Nie trafia na stronę.')
                            ->required()
                            ->maxLength(160),

                        TextInput::make('alt')
                            ->label('Opis alternatywny (ALT)')
                            ->helperText('Co widać na zdjęciu. Używany wszędzie tam, gdzie wstawisz ten plik.')
                            ->required()
                            ->maxLength(180),

                        TextInput::make('caption')
                            ->label('Podpis (opcjonalny)')
                            ->maxLength(240),
                    ]),
            ]);
    }
}
