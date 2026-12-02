<?php

declare(strict_types=1);

namespace App\Filament\Resources\Submissions;

use App\Cms\Forms\Submission;
use App\Filament\Resources\Submissions\Pages\ListSubmissions;
use App\Filament\Resources\Submissions\Pages\ViewSubmission;
use App\Filament\Resources\Submissions\Schemas\SubmissionInfolist;
use App\Filament\Resources\Submissions\Tables\SubmissionsTable;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * Skrzynka zgłoszeń z formularza.
 *
 * Tylko do odczytu: wiadomości przychodzą z zewnątrz i nikt ich nie edytuje
 * ani nie dopisuje ręcznie. Można je przeczytać, oznaczyć i usunąć.
 */
class SubmissionResource extends Resource
{
    protected static ?string $model = Submission::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $navigationLabel = 'Wiadomości z formularza';

    protected static \UnitEnum|string|null $navigationGroup = 'Skrzynka';

    protected static ?string $modelLabel = 'zgłoszenie';

    protected static ?string $pluralModelLabel = 'Zgłoszenia';

    protected static ?int $navigationSort = 1;

    public static function infolist(Schema $schema): Schema
    {
        return SubmissionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SubmissionsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    /** Licznik nieprzeczytanych przy pozycji w menu. */
    public static function getNavigationBadge(): ?string
    {
        $unread = Submission::query()->unread()->count();

        return $unread > 0 ? (string) $unread : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSubmissions::route('/'),
            'view' => ViewSubmission::route('/{record}'),
        ];
    }
}
