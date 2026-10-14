<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Services\AdminDeletionGuard;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /** @var array<int, array<string, mixed>> */
    protected array $assignments = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->assignments = $data['assignments'] ?? [];
        unset($data['assignments']);

        return $data;
    }

    protected function handleRecordCreation(array $data): Model
    {
        $record = parent::handleRecordCreation($data);

        AdminDeletionGuard::syncUserAssignments($record, $this->assignments);

        return $record;
    }
}
