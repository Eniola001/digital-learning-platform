<?php

namespace App\Filament\Resources\Terms\Pages;

use App\Filament\Resources\Terms\TermResource;
use App\Services\AdminDeletionGuard;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditTerm extends EditRecord
{
    protected static string $resource = TermResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->before(function (DeleteAction $action): void {
                    $reason = AdminDeletionGuard::termBlockReason($this->getRecord());

                    if ($reason === null) {
                        return;
                    }

                    Notification::make()->danger()->title('Cannot delete term')->body($reason)->send();
                    $action->halt();
                }),
        ];
    }
}
