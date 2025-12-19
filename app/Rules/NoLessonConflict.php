<?php

namespace App\Rules;

use App\Services\LessonConflictChecker;
use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class NoLessonConflict implements ValidationRule
{
    protected int $instructorId;
    protected int $vehicleId;
    protected ?int $excludeLessonId;

    public function __construct(int $instructorId, int $vehicleId, ?int $excludeLessonId = null)
    {
        $this->instructorId = $instructorId;
        $this->vehicleId = $vehicleId;
        $this->excludeLessonId = $excludeLessonId;
    }

    /**
     * Run the validation rule.
     *
     * @param  \Closure(string, ?string): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $conflictChecker = new LessonConflictChecker();

        // Get start_time and end_time from the data
        $data = request()->all();
        $startTime = Carbon::parse($data['start_time'] ?? $value);
        $endTime = Carbon::parse($data['end_time'] ?? $value);

        // Ensure end_time is after start_time
        if ($endTime->lte($startTime)) {
            $fail('The end time must be after the start time.');
            return;
        }

        // Check availability
        $availability = $conflictChecker->checkAvailability(
            $this->instructorId,
            $this->vehicleId,
            $startTime,
            $endTime,
            $this->excludeLessonId
        );

        if (!$availability['available']) {
            $messages = [];

            if (!$availability['instructor_available']) {
                $messages[] = 'The instructor is already booked during this time (including 15-minute travel buffer).';
            }

            if (!$availability['vehicle_available']) {
                $messages[] = 'The vehicle is already assigned to another lesson during this time (including 15-minute travel buffer).';
            }

            $fail(implode(' ', $messages));
        }
    }
}

