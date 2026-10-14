<?php

namespace App\Filament\Resources\Terms\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TermsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Term')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('academicSession.name')
                    ->label('Academic Session')
                    ->searchable()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('academic_session_id')
                    ->label('Academic Session')
                    ->relationship('academicSession', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->defaultSort('name')
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
