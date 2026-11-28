<?php

declare(strict_types=1);

namespace App\Filament\Resources\Submissions\Pages;

use App\Cms\Forms\Submission;
use App\Filament\Resources\Submissions\SubmissionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;

/**
 * @property-read Submission $record
 */
class ViewSubmission extends ViewRecord
{
    protected static string $resource = SubmissionResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        // Otwarcie zgłoszenia jest jego przeczytaniem — nikt nie powinien
        // musieć klikać dodatkowego przycisku, żeby zdjąć licznik z menu.
        $this->record->markAsRead();
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
