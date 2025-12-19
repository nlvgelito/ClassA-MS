<?php

namespace App\Filament\Resources\LessonResource\Pages;

use App\Filament\Resources\LessonResource;
use App\Filament\Resources\LessonResource\Actions\SuggestGapAction;
use App\Models\Lesson;
use Filament\Actions;
use Filament\Forms\Form;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Pages\ListRecords\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListLessons extends ListRecords
{
    protected static string $resource = LessonResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->model(Lesson::class)
                ->form(fn (Form $form): Form => LessonResource::form($form)),
            Actions\Action::make('calendar')
                ->label('Calendar View')
                ->icon('heroicon-o-calendar')
                ->url(fn () => LessonResource::getUrl('calendar')),
            SuggestGapAction::make('suggestGap'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            LessonResource\Widgets\LessonsTodayWidget::class,
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All Lessons'),
            'today' => Tab::make('Today')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereDate('start_time', today())),
            'pending' => Tab::make('Pending')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'pending')),
            'confirmed' => Tab::make('Confirmed')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'confirmed')),
            'completed' => Tab::make('Completed')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'completed')),
        ];
    }
}

