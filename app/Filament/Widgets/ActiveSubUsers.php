<?php

namespace App\Filament\Widgets;

use App\Models\User;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class ActiveSubUsers extends TableWidget
{
    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Active Sub-users';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => User::query()
                ->activeSubUsers()
                ->withDashboardLessonAccessCounts()
                ->orderBy('name'))
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('username')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('assigned_classes_count')
                    ->label('Assigned Classes')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('accessible_lessons_count')
                    ->label('Accessible Lessons')
                    ->numeric()
                    ->sortable(),
            ]);
    }
}
