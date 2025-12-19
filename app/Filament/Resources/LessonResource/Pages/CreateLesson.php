<?php

namespace App\Filament\Resources\LessonResource\Pages;

use App\Filament\Resources\LessonResource;
use App\Models\Lesson;
use App\Services\LessonConflictChecker;
use Carbon\Carbon;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateLesson extends CreateRecord
{
    protected static string $resource = LessonResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $lessonType = $data['lesson_type'] ?? 'practical';

        // Handle theoretical lessons - extract students from form data
        if ($lessonType === 'theoretical') {
            if (isset($data['students']) && is_array($data['students']) && !empty($data['students'])) {
                // Store students for afterCreate hook
                $this->studentsToAttach = $data['students'];
            }
            // Remove students from data (not a fillable field)
            unset($data['students']);
            // Clear student_id and vehicle_id for theoretical lessons
            $data['student_id'] = null;
            $data['vehicle_id'] = null;
        } else {
            // For practical lessons, ensure students field is removed
            unset($data['students']);
        }

        return $data;
    }

    protected function beforeCreate(): void
    {
        $data = $this->form->getState();
        $lessonType = $data['lesson_type'] ?? 'practical';

        // Validate practical lessons have required fields
        if ($lessonType === 'practical') {
            if (empty($data['student_id']) || empty($data['vehicle_id'])) {
                throw ValidationException::withMessages([
                    'student_id' => ['Student is required for practical lessons.'],
                    'vehicle_id' => ['Vehicle is required for practical lessons.'],
                ]);
            }
        }

        // Validate no conflicts
        $this->validateNoConflicts($data);
    }

    protected function afterCreate(): void
    {
        // Attach students for theoretical lessons
        if ($this->record->isTheoretical() && isset($this->studentsToAttach) && is_array($this->studentsToAttach) && !empty($this->studentsToAttach)) {
            $this->record->students()->sync($this->studentsToAttach);
        }
    }

    protected function validateNoConflicts(array $data): void
    {
        $lessonType = $data['lesson_type'] ?? 'practical';
        $vehicleId = $lessonType === 'practical' ? ($data['vehicle_id'] ?? null) : null;

        if (empty($data['instructor_id']) || empty($data['start_time']) || empty($data['end_time'])) {
            return; // Let Filament's form validation handle required fields
        }

        $conflictChecker = new LessonConflictChecker();
        $startTime = Carbon::parse($data['start_time']);
        $endTime = Carbon::parse($data['end_time']);

        // Check instructor availability
        $instructorCheck = $conflictChecker->checkInstructorAvailability(
            $data['instructor_id'],
            $startTime,
            $endTime
        );

        if (!$instructorCheck['available']) {
            throw ValidationException::withMessages([
                'start_time' => ['The instructor is already booked during this time (including 15-minute travel buffer).'],
            ]);
        }

        // Check vehicle availability only for practical lessons
        if ($vehicleId !== null) {
            $vehicleCheck = $conflictChecker->checkVehicleAvailability(
                $vehicleId,
                $startTime,
                $endTime
            );

            if (!$vehicleCheck['available']) {
                throw ValidationException::withMessages([
                    'vehicle_id' => ['The vehicle is already assigned to another lesson during this time (including 15-minute travel buffer).'],
                ]);
            }
        }
    }
}

