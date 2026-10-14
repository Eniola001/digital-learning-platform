<?php

namespace App\Filament\Resources\Lessons\Schemas;

use App\Models\AcademicSession;
use App\Models\Lesson;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Term;
use App\Services\LessonFileManager;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;

class LessonForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Academic Context')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('academic_session_id')
                                    ->label('Academic Session')
                                    ->options(fn (): array => AcademicSession::query()->orderBy('name')->pluck('name', 'id')->all())
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(fn (Set $set): mixed => $set('term_id', null)),
                                Select::make('term_id')
                                    ->label('Term')
                                    ->options(fn (Get $get): array => filled($get('academic_session_id'))
                                        ? Term::query()->where('academic_session_id', $get('academic_session_id'))->orderBy('name')->pluck('name', 'id')->all()
                                        : [])
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->rules(fn (Get $get): array => [
                                        Rule::exists('terms', 'id')->where('academic_session_id', $get('academic_session_id')),
                                    ]),
                                Select::make('school_class_id')
                                    ->label('Class')
                                    ->options(fn (): array => SchoolClass::query()->orderBy('name')->pluck('name', 'id')->all())
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(fn (Set $set): mixed => $set('subject_id', null)),
                                Select::make('subject_id')
                                    ->label('Subject')
                                    ->options(fn (Get $get): array => filled($get('school_class_id'))
                                        ? Subject::query()
                                            ->whereHas('schoolClasses', fn ($query) => $query->whereKey($get('school_class_id')))
                                            ->orderBy('name')
                                            ->pluck('name', 'id')
                                            ->all()
                                        : [])
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->rules(fn (Get $get): array => [
                                        Rule::exists('class_subjects', 'subject_id')->where('school_class_id', $get('school_class_id')),
                                    ]),
                            ]),
                    ]),
                Section::make('Lesson Details')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('week_number')
                                    ->label('Week Number')
                                    ->required()
                                    ->integer()
                                    ->minValue(1),
                                TextInput::make('lesson_number')
                                    ->label('Lesson Number')
                                    ->required()
                                    ->integer()
                                    ->minValue(1)
                                    ->rules(fn (Get $get, ?Lesson $record): array => [
                                        Rule::unique('lessons', 'lesson_number')
                                            ->where('academic_session_id', $get('academic_session_id'))
                                            ->where('term_id', $get('term_id'))
                                            ->where('school_class_id', $get('school_class_id'))
                                            ->where('subject_id', $get('subject_id'))
                                            ->where('week_number', $get('week_number'))
                                            ->ignore($record?->id),
                                    ])
                                    ->validationMessages([
                                        'unique' => 'A lesson with this number already exists for the selected session, term, class, subject, and week.',
                                    ]),
                            ]),
                        TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Introduction to Algebra'),
                        Textarea::make('description')
                            ->columnSpanFull(),
                    ]),
                Section::make('Private Lesson File')
                    ->description('Supported files: PDF, Word, and PowerPoint. Maximum size: 50 MB.')
                    ->schema([
                        FileUpload::make('file_path')
                            ->label('File')
                            ->disk('local')
                            ->directory('lessons')
                            ->visibility('private')
                            ->acceptedFileTypes(LessonFileManager::ACCEPTED_FILE_TYPES)
                            ->maxSize(LessonFileManager::MAX_UPLOAD_SIZE_KB)
                            ->storeFileNamesIn('original_filename')
                            ->downloadable(false)
                            ->openable(false)
                            ->previewable(false)
                            ->required(fn (?Lesson $record): bool => blank($record?->file_path)),
                    ]),
            ]);
    }
}
