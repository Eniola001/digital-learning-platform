<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Services\AdminDeletionGuard;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    /** @var array<int, array<string, mixed>> */
    protected array $assignments = [];

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['assignments'] = $this->getRecord()->assignedSubjects()
            ->orderByPivot('school_class_id')
            ->orderBy('subjects.name')
            ->get()
            ->map(fn ($subject): array => [
                'school_class_id' => $subject->pivot->school_class_id,
                'subject_id' => $subject->id,
            ])
            ->all();

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->assignments = $data['assignments'] ?? [];
        unset($data['assignments']);

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record = parent::handleRecordUpdate($record, $data);

        AdminDeletionGuard::syncUserAssignments($record, $this->assignments);

        return $record;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->before(function (DeleteAction $action): void {
                    $reason = AdminDeletionGuard::userBlockReason($this->getRecord());

                    if ($reason === null) {
                        return;
                    }

                    Notification::make()->danger()->title('Cannot delete user')->body($reason)->send();
                    $action->halt();
                }),
        ];
    }
}
