<?php

namespace App\Filament\Resources\Lessons\Tables;

use App\Models\Lesson;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class LessonsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('academicSession.name')
                    ->label('Session')
                    ->sortable(),
                TextColumn::make('term.name')
                    ->sortable(),
                TextColumn::make('schoolClass.name')
                    ->label('Class')
                    ->sortable(),
                TextColumn::make('subject.name')
                    ->sortable(),
                TextColumn::make('week_number')
                    ->label('Week')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('lesson_number')
                    ->label('Lesson')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('file_type')
                    ->label('File Type')
                    ->badge()
                    ->formatStateUsing(fn (?string $state, Lesson $record): string => $record->displayFileType())
                    ->color(fn (?string $state, Lesson $record): string => $record->isPdf() ? 'success' : 'gray'),
                TextColumn::make('original_filename')
                    ->label('File')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('uploader.name')
                    ->label('Uploaded By')
                    ->toggleable(),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('academic_session_id')
                    ->label('Academic Session')
                    ->relationship('academicSession', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('term_id')
                    ->label('Term')
                    ->relationship('term', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('school_class_id')
                    ->label('Class')
                    ->relationship('schoolClass', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('subject_id')
                    ->label('Subject')
                    ->relationship('subject', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('week_number')
                    ->label('Week')
                    ->options(fn (): array => array_combine(range(1, 20), range(1, 20))),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
