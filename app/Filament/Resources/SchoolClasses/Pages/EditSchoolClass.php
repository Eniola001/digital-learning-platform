<?php

namespace App\Filament\Resources\SchoolClasses\Pages;

use App\Filament\Resources\SchoolClasses\SchoolClassResource;
use App\Services\AdminDeletionGuard;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditSchoolClass extends EditRecord
{
    protected static string $resource = SchoolClassResource::class;

    /** @var array<int, int|string> */
    protected array $subjectIds = [];

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['subject_ids'] = $this->getRecord()->subjects()->pluck('subjects.id')->all();

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->subjectIds = $data['subject_ids'] ?? [];
        unset($data['subject_ids']);

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record = parent::handleRecordUpdate($record, $data);

        AdminDeletionGuard::syncClassSubjects($record, $this->subjectIds);

        return $record;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->before(function (DeleteAction $action): void {
                    $reason = AdminDeletionGuard::schoolClassBlockReason($this->getRecord());

                    if ($reason === null) {
                        return;
                    }

                    Notification::make()->danger()->title('Cannot delete class')->body($reason)->send();
                    $action->halt();
                }),
        ];
    }
}
