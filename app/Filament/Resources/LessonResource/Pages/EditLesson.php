<?php

namespace App\Filament\Resources\LessonResource\Pages;

use App\Filament\Resources\LessonResource;
use App\Services\LessonConflictChecker;
use Carbon\Carbon;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditLesson extends EditRecord
{
    protected static string $resource = LessonResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Load students for theoretical lessons
        if ($this->record->isTheoretical()) {
            $data['students'] = $this->record->students->pluck('id')->toArray();
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $lessonType = $data['lesson_type'] ?? $this->record->lesson_type ?? 'practical';

        // Handle theoretical lessons - extract students from form data
        if ($lessonType === 'theoretical') {
            if (isset($data['students']) && is_array($data['students']) && !empty($data['students'])) {
                // Store students for afterSave hook
                $this->studentsToSync = $data['students'];
            } else {
                // If no students provided for theoretical lesson, set empty array
                $this->studentsToSync = [];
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

    protected function beforeSave(): void
    {
        $data = $this->form->getState();
        $lessonType = $data['lesson_type'] ?? $this->record->lesson_type ?? 'practical';

        // Validate practical lessons have required fields
        if ($lessonType === 'practical') {
            if (empty($data['student_id']) || empty($data['vehicle_id'])) {
                throw ValidationException::withMessages([
                    'student_id' => ['Student is required for practical lessons.'],
                    'vehicle_id' => ['Vehicle is required for practical lessons.'],
                ]);
            }
        }

        // Validate no conflicts (excluding current lesson)
        $this->validateNoConflicts($data);
    }

    protected function afterSave(): void
    {
        // Sync students for theoretical lessons
        if (isset($this->studentsToSync) && is_array($this->studentsToSync)) {
            $this->record->students()->sync($this->studentsToSync);
        } elseif ($this->record->isTheoretical()) {
            // If no students provided but it's theoretical, clear existing
            $this->record->students()->sync([]);
        }
    }

    protected function validateNoConflicts(array $data): void
    {
        $lessonType = $data['lesson_type'] ?? $this->record->lesson_type ?? 'practical';
        $vehicleId = $lessonType === 'practical' ? ($data['vehicle_id'] ?? $this->record->vehicle_id ?? null) : null;

        if (empty($data['instructor_id']) || empty($data['start_time']) || empty($data['end_time'])) {
            return; // Let Filament's form validation handle required fields
        }

        $conflictChecker = new LessonConflictChecker();
        $startTime = Carbon::parse($data['start_time']);
        $endTime = Carbon::parse($data['end_time']);

        // Check instructor availability (excluding current lesson)
        $instructorCheck = $conflictChecker->checkInstructorAvailability(
            $data['instructor_id'],
            $startTime,
            $endTime,
            $this->record->id // Exclude current lesson from conflict check
        );

        if (!$instructorCheck['available']) {
            throw ValidationException::withMessages([
                'start_time' => ['The instructor is already booked during this time (including 15-minute travel buffer).'],
            ]);
        }

        // Check vehicle availability only for practical lessons (excluding current lesson)
        if ($vehicleId !== null) {
            $vehicleCheck = $conflictChecker->checkVehicleAvailability(
                $vehicleId,
                $startTime,
                $endTime,
                $this->record->id // Exclude current lesson from conflict check
            );

            if (!$vehicleCheck['available']) {
                throw ValidationException::withMessages([
                    'vehicle_id' => ['The vehicle is already assigned to another lesson during this time (including 15-minute travel buffer).'],
                ]);
            }
        }
    }
}

