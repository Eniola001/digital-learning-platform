<?php

namespace App\Filament\Resources\Lessons\Pages;

use App\Filament\Resources\Lessons\LessonResource;
use App\Services\LessonFileManager;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLesson extends EditRecord
{
    protected static string $resource = LessonResource::class;

    protected ?string $previousFilePath = null;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $this->previousFilePath = $this->getRecord()->file_path;

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->previousFilePath = $this->getRecord()
            ->newQuery()
            ->whereKey($this->getRecord()->getKey())
            ->value('file_path');

        return LessonFileManager::applyMetadata($data);
    }

    protected function afterSave(): void
    {
        $currentFilePath = $this->getRecord()->refresh()->file_path;

        if (filled($this->previousFilePath) && $this->previousFilePath !== $currentFilePath) {
            LessonFileManager::deleteFile($this->previousFilePath);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->before(fn (): null => LessonFileManager::deleteLessonFile($this->getRecord())),
        ];
    }
}
