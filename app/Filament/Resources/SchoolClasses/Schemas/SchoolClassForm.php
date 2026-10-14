<?php

namespace App\Filament\Resources\SchoolClasses\Schemas;

use App\Models\Subject;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SchoolClassForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Class')
                    ->schema([
                        TextInput::make('name')
                            ->label('Class Name')
                            ->placeholder('JSS 2')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                    ]),
                Section::make('Offered Subjects')
                    ->schema([
                        CheckboxList::make('subject_ids')
                            ->label('Subjects')
                            ->options(fn (): array => Subject::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->columns(2)
                            ->bulkToggleable(),
                    ]),
            ]);
    }
}
