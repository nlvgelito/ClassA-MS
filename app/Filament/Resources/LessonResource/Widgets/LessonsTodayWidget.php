<?php

namespace App\Filament\Resources\LessonResource\Widgets;

use App\Models\Lesson;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class LessonsTodayWidget extends BaseWidget
{
    protected function getStats(): array
    {
        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();

        $totalToday = Lesson::whereBetween('start_time', [$todayStart, $todayEnd])
            ->count();

        $confirmedToday = Lesson::whereBetween('start_time', [$todayStart, $todayEnd])
            ->where('status', 'confirmed')
            ->count();

        $completedToday = Lesson::whereBetween('start_time', [$todayStart, $todayEnd])
            ->where('status', 'completed')
            ->count();

        return [
            Stat::make('Total Lessons Today', $totalToday)
                ->description('All lessons scheduled for today')
                ->descriptionIcon('heroicon-m-calendar')
                ->color('primary'),

            Stat::make('Confirmed Today', $confirmedToday)
                ->description('Lessons confirmed for today')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success'),

            Stat::make('Completed Today', $completedToday)
                ->description('Lessons completed today')
                ->descriptionIcon('heroicon-m-check-badge')
                ->color('info'),
        ];
    }
}

