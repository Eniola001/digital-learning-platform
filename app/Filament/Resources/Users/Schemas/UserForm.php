<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Account')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('name')
                                    ->required()
                                    ->maxLength(255),
                                TextInput::make('username')
                                    ->required()
                                    ->maxLength(255)
                                    ->unique(ignoreRecord: true),
                                Select::make('role')
                                    ->required()
                                    ->options([
                                        User::ROLE_ADMIN => 'Admin',
                                        User::ROLE_SUB_USER => 'Sub-user',
                                    ])
                                    ->live()
                                    ->default(User::ROLE_SUB_USER),
                                Toggle::make('is_active')
                                    ->label('Active')
                                    ->default(true),
                                TextInput::make('password')
                                    ->password()
                                    ->revealable()
                                    ->minLength(8)
                                    ->required(fn (string $operation): bool => $operation === 'create')
                                    ->dehydrated(fn (?string $state): bool => filled($state))
                                    ->helperText('Leave blank when editing to keep the current password.'),
                            ]),
                    ]),
                Section::make('Class & Subject Access')
                    ->description('Assignments apply only to sub-users. Admins can access all lessons through their role.')
                    ->visible(fn (Get $get): bool => $get('role') === User::ROLE_SUB_USER)
                    ->schema([
                        Repeater::make('assignments')
                            ->label('Assignments')
                            ->schema([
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
                                    ->required(),
                            ])
                            ->columns(2)
                            ->addActionLabel('Add access')
                            ->reorderable(false),
                    ]),
            ]);
    }
}
