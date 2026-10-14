<?php

namespace App\Filament\Resources\AcademicSessions\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AcademicSessionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Academic Session')
                    ->schema([
                        TextInput::make('name')
                            ->label('Name')
                            ->placeholder('2026/2027')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        DatePicker::make('starts_at')
                            ->label('Starts At')
                            ->beforeOrEqual('ends_at'),
                        DatePicker::make('ends_at')
                            ->label('Ends At')
                            ->afterOrEqual('starts_at'),
                    ])
                    ->columns(3),
            ]);
    }
}
