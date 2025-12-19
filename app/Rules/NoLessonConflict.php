<?php

namespace App\Rules;

use App\Services\LessonConflictChecker;
use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class NoLessonConflict implements ValidationRule
{
    protected int $instructorId;
    protected ?int $vehicleId;
    protected ?int $excludeLessonId;

    public function __construct(int $instructorId, ?int $vehicleId = null, ?int $excludeLessonId = null)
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
        // Try to get from request first (for API/form submissions), then fallback to value
        $data = request()->all();
        
        // If data is empty, try to get from the validation data
        if (empty($data['start_time']) && empty($data['end_time'])) {
            // This might be called during Filament form validation
            // The data should be available in the validator's data
            $validator = validator(request()->all(), []);
            $data = array_merge($validator->getData(), request()->all());
        }
        
        $startTime = Carbon::parse($data['start_time'] ?? $value);
        $endTime = Carbon::parse($data['end_time'] ?? $value);

        // Ensure end_time is after start_time
        if ($endTime->lte($startTime)) {
            $fail('The end time must be after the start time.');
            return;
        }

        // Check instructor availability (always required)
        $instructorCheck = $conflictChecker->checkInstructorAvailability(
            $this->instructorId,
            $startTime,
            $endTime,
            $this->excludeLessonId
        );

        if (!$instructorCheck['available']) {
            $fail('The instructor is already booked during this time (including 15-minute travel buffer).');
            return;
        }

        // Check vehicle availability only if vehicle is provided (practical lessons)
        if ($this->vehicleId !== null) {
            $vehicleCheck = $conflictChecker->checkVehicleAvailability(
                $this->vehicleId,
                $startTime,
                $endTime,
                $this->excludeLessonId
            );

            if (!$vehicleCheck['available']) {
                $fail('The vehicle is already assigned to another lesson during this time (including 15-minute travel buffer).');
            }
        }
    }
}

