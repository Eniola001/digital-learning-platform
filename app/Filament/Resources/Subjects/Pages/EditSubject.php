<?php

namespace App\Filament\Resources\Subjects\Pages;

use App\Filament\Resources\Subjects\SubjectResource;
use App\Services\AdminDeletionGuard;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditSubject extends EditRecord
{
    protected static string $resource = SubjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->before(function (DeleteAction $action): void {
                    $reason = AdminDeletionGuard::subjectBlockReason($this->getRecord());

                    if ($reason === null) {
                        return;
                    }

                    Notification::make()->danger()->title('Cannot delete subject')->body($reason)->send();
                    $action->halt();
                }),
        ];
    }
}
