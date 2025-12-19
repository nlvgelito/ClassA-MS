<?php

namespace App\Filament\Resources\LessonResource\Widgets;

use App\Filament\Resources\LessonResource;
use App\Models\Lesson;
use Illuminate\Database\Eloquent\Model;
use Saade\FilamentFullCalendar\Widgets\FullCalendarWidget;

class LessonCalendarWidget extends FullCalendarWidget
{
    public Model | string | null $model = Lesson::class;

    /**
     * FullCalendar will call this function whenever it needs new event data.
     * This is triggered when the user clicks prev/next or switches views on the calendar.
     */
    public function fetchEvents(array $fetchInfo): array
    {
        return Lesson::query()
            ->where('start_time', '>=', $fetchInfo['start'])
            ->where('end_time', '<=', $fetchInfo['end'])
            ->get()
            ->map(function (Lesson $lesson) {
                return [
                    'id' => $lesson->id,
                    'title' => $lesson->student->name . ' - ' . $lesson->vehicle->full_name,
                    'start' => $lesson->start_time,
                    'end' => $lesson->end_time,
                    'url' => LessonResource::getUrl('edit', ['record' => $lesson]),
                    'backgroundColor' => $this->getStatusColor($lesson->status),
                    'borderColor' => $this->getStatusColor($lesson->status),
                ];
            })
            ->toArray();
    }

    protected function getStatusColor(string $status): string
    {
        return match ($status) {
            'pending' => '#f59e0b', // amber
            'confirmed' => '#10b981', // green
            'completed' => '#3b82f6', // blue
            'no_show' => '#ef4444', // red
            default => '#6b7280', // gray
        };
    }

    public function config(): array
    {
        return [
            'firstDay' => 1, // Monday
            'headerToolbar' => [
                'left' => 'prev,next today',
                'center' => 'title',
                'right' => 'dayGridMonth,timeGridWeek,timeGridDay,listWeek',
            ],
            'initialView' => 'dayGridMonth',
            'navLinks' => true,
            'editable' => false,
            'selectable' => true,
            'dayMaxEvents' => true,
        ];
    }
}

