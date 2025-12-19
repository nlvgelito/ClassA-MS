<?php

namespace App\Filament\Resources\LessonResource\Actions;

use App\Models\Lesson;
use App\Models\User;
use App\Services\LessonConflictChecker;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Actions\Action;

class SuggestGapAction extends Action
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Suggest Gap')
            ->icon('heroicon-o-clock')
            ->color('info')
            ->form([
                \Filament\Forms\Components\Select::make('instructor_id')
                    ->label('Instructor')
                    ->options(function () {
                        return \App\Models\User::where('role', 'instructor')
                            ->pluck('name', 'id');
                    })
                    ->required()
                    ->searchable()
                    ->preload()
                    ->reactive()
                    ->afterStateUpdated(fn ($state, \Filament\Forms\Set $set) => $set('suggestions', [])),

                \Filament\Forms\Components\Select::make('duration')
                    ->label('Lesson Duration (minutes)')
                    ->options([
                        30 => '30 minutes',
                        60 => '60 minutes',
                        90 => '90 minutes',
                        120 => '120 minutes',
                    ])
                    ->default(60)
                    ->required()
                    ->reactive(),

                \Filament\Forms\Components\DatePicker::make('date')
                    ->label('Date')
                    ->default(now())
                    ->required()
                    ->reactive(),

                \Filament\Forms\Components\Placeholder::make('suggestions')
                    ->label('Suggested Times')
                    ->content(function (\Filament\Forms\Get $get) {
                        $instructorId = $get('instructor_id');
                        $duration = $get('duration');
                        $date = $get('date');

                        if (!$instructorId || !$duration || !$date) {
                            return 'Please fill in all fields to see suggestions.';
                        }

                        $suggestions = self::findGaps($instructorId, $duration, Carbon::parse($date));

                        if (empty($suggestions)) {
                            return 'No available gaps found for this instructor on the selected date.';
                        }

                        $html = '<div class="space-y-2">';
                        foreach ($suggestions as $suggestion) {
                            $html .= sprintf(
                                '<div class="p-2 bg-gray-100 rounded">
                                    <strong>%s - %s</strong><br>
                                    <span class="text-sm text-gray-600">Duration: %d minutes</span>
                                </div>',
                                $suggestion['start']->format('g:i A'),
                                $suggestion['end']->format('g:i A'),
                                $suggestion['duration']
                            );
                        }
                        $html .= '</div>';

                        return new \Illuminate\Support\HtmlString($html);
                    }),
            ])
            ->action(function (array $data) {
                $instructorId = $data['instructor_id'];
                $duration = $data['duration'];
                $date = Carbon::parse($data['date']);

                $suggestions = self::findGaps($instructorId, $duration, $date);

                if (empty($suggestions)) {
                    Notification::make()
                        ->title('No gaps found')
                        ->body('No available gaps found for this instructor on the selected date.')
                        ->warning()
                        ->send();

                    return;
                }

                Notification::make()
                    ->title('Gaps found')
                    ->body('Found ' . count($suggestions) . ' available time slot(s). Check the form for details.')
                    ->success()
                    ->send();
            });
    }

    /**
     * Find gaps in instructor's schedule
     *
     * @param int $instructorId
     * @param int $duration Duration in minutes
     * @param Carbon $date
     * @return array
     */
    protected static function findGaps(int $instructorId, int $duration, Carbon $date): array
    {
        $instructor = User::find($instructorId);
        if (!$instructor || !$instructor->isInstructor()) {
            return [];
        }

        // Get instructor's working hours
        $workingStart = $instructor->working_hours_start 
            ? Carbon::parse($instructor->working_hours_start)->setDateFrom($date)
            : $date->copy()->setTime(9, 0); // Default 9 AM

        $workingEnd = $instructor->working_hours_end 
            ? Carbon::parse($instructor->working_hours_end)->setDateFrom($date)
            : $date->copy()->setTime(17, 0); // Default 5 PM

        // Get all lessons for this instructor on this date
        $lessons = Lesson::forInstructor($instructorId)
            ->whereDate('start_time', $date)
            ->whereIn('status', ['pending', 'confirmed'])
            ->orderBy('start_time')
            ->get();

        $conflictChecker = new LessonConflictChecker();
        $bufferMinutes = LessonConflictChecker::getTravelBufferMinutes();
        $gaps = [];

        // Check gap before first lesson
        if ($lessons->isEmpty()) {
            // No lessons, entire day is available
            $endTime = $workingStart->copy()->addMinutes($duration);
            if ($endTime->lte($workingEnd)) {
                $gaps[] = [
                    'start' => $workingStart->copy(),
                    'end' => $endTime,
                    'duration' => $duration,
                ];
            }
        } else {
            // Check gap at start of day
            $firstLesson = $lessons->first();
            $gapStart = $workingStart->copy();
            $gapEnd = $firstLesson->start_time->copy()->subMinutes($bufferMinutes);
            
            if ($gapEnd->diffInMinutes($gapStart) >= $duration) {
                $gaps[] = [
                    'start' => $gapStart,
                    'end' => $gapStart->copy()->addMinutes($duration),
                    'duration' => $duration,
                ];
            }

            // Check gaps between lessons
            for ($i = 0; $i < $lessons->count() - 1; $i++) {
                $currentLesson = $lessons[$i];
                $nextLesson = $lessons[$i + 1];

                $gapStart = $currentLesson->end_time->copy()->addMinutes($bufferMinutes);
                $gapEnd = $nextLesson->start_time->copy()->subMinutes($bufferMinutes);

                $availableMinutes = $gapEnd->diffInMinutes($gapStart);

                if ($availableMinutes >= $duration) {
                    $gaps[] = [
                        'start' => $gapStart,
                        'end' => $gapStart->copy()->addMinutes($duration),
                        'duration' => $duration,
                    ];
                }
            }

            // Check gap at end of day
            $lastLesson = $lessons->last();
            $gapStart = $lastLesson->end_time->copy()->addMinutes($bufferMinutes);
            $gapEnd = $workingEnd->copy();

            if ($gapEnd->diffInMinutes($gapStart) >= $duration) {
                $gaps[] = [
                    'start' => $gapStart,
                    'end' => $gapStart->copy()->addMinutes($duration),
                    'duration' => $duration,
                ];
            }
        }

        return $gaps;
    }
}

