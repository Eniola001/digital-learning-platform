<?php

namespace App\Filament\Resources\Terms\Schemas;

use App\Models\Term;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;

class TermForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Term')
                    ->schema([
                        Select::make('academic_session_id')
                            ->label('Academic Session')
                            ->relationship('academicSession', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('name')
                            ->label('Term Name')
                            ->placeholder('First Term')
                            ->required()
                            ->maxLength(255)
                            ->rules(fn (Get $get, ?Term $record): array => [
                                Rule::unique('terms', 'name')
                                    ->where('academic_session_id', $get('academic_session_id'))
                                    ->ignore($record?->id),
                            ]),
                    ])
                    ->columns(2),
            ]);
    }
}
