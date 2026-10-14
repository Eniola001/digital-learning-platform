<?php

namespace App\Filament\Resources\SchoolClasses\Pages;

use App\Filament\Resources\SchoolClasses\SchoolClassResource;
use App\Services\AdminDeletionGuard;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateSchoolClass extends CreateRecord
{
    protected static string $resource = SchoolClassResource::class;

    /** @var array<int, int|string> */
    protected array $subjectIds = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->subjectIds = $data['subject_ids'] ?? [];
        unset($data['subject_ids']);

        return $data;
    }

    protected function handleRecordCreation(array $data): Model
    {
        $record = parent::handleRecordCreation($data);

        AdminDeletionGuard::syncClassSubjects($record, $this->subjectIds);

        return $record;
    }
}
