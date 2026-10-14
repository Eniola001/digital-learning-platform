<?php

namespace App\Filament\Resources\AcademicSessions\Pages;

use App\Filament\Resources\AcademicSessions\AcademicSessionResource;
use App\Services\AdminDeletionGuard;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditAcademicSession extends EditRecord
{
    protected static string $resource = AcademicSessionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->before(function (DeleteAction $action): void {
                    $reason = AdminDeletionGuard::academicSessionBlockReason($this->getRecord());

                    if ($reason === null) {
                        return;
                    }

                    Notification::make()->danger()->title('Cannot delete academic session')->body($reason)->send();
                    $action->halt();
                }),
        ];
    }
}
