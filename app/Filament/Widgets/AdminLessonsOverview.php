<?php

namespace App\Filament\Widgets;

use App\Models\Lesson;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class AdminLessonsOverview extends TableWidget
{
    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Lessons Overview';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Lesson::query()->with(['academicSession', 'term', 'schoolClass', 'subject', 'uploader'])->latest('updated_at'))
            ->columns([
                TextColumn::make('title')
                    ->label('Lesson Title')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('academicSession.name')
                    ->label('Academic Session')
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
                    ->label('Lesson Number')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('file_type')
                    ->label('File Type')
                    ->badge()
                    ->formatStateUsing(fn (?string $state, Lesson $record): string => $record->displayFileType())
                    ->color(fn (?string $state, Lesson $record): string => $record->isPdf() ? 'success' : 'gray'),
                TextColumn::make('uploader.name')
                    ->label('Uploaded By')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('academic_session_id')
                    ->label('Academic Session')
                    ->relationship('academicSession', 'name')
                    ->searchable(),
                SelectFilter::make('term_id')
                    ->label('Term')
                    ->relationship('term', 'name')
                    ->searchable(),
                SelectFilter::make('school_class_id')
                    ->label('Class')
                    ->relationship('schoolClass', 'name')
                    ->searchable(),
                SelectFilter::make('subject_id')
                    ->label('Subject')
                    ->relationship('subject', 'name')
                    ->searchable(),
                SelectFilter::make('week_number')
                    ->label('Week')
                    ->options(fn (): array => array_combine(range(1, 20), range(1, 20))),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('View')
                    ->icon(Heroicon::Eye)
                    ->url(fn (Lesson $record): string => route('lessons.view', $record))
                    ->openUrlInNewTab()
                    ->visible(fn (Lesson $record): bool => $record->isPdf()),
                Action::make('download')
                    ->label('Download')
                    ->icon(Heroicon::ArrowDownTray)
                    ->url(fn (Lesson $record): string => route('lessons.download', $record)),
            ])
            ->defaultSort('updated_at', 'desc');
    }
}
