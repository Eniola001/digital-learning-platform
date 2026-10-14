<?php

namespace App\Filament\Widgets;

use App\Models\Lesson;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class LmsOverviewWidget extends StatsOverviewWidget
{
    protected static ?int $sort = -10;

    protected function getStats(): array
    {
        return [
            Stat::make('Total Active Users', User::query()->where('is_active', true)->count()),
            Stat::make('Total Classes', SchoolClass::query()->count()),
            Stat::make('Total Subjects', Subject::query()->count()),
            Stat::make('Total Lessons', Lesson::query()->count()),
        ];
    }
}
