<?php

namespace App\Filament\Resources\LessonResource\Pages;

use App\Filament\Resources\LessonResource;
use App\Models\Lesson;
use App\Rules\NoLessonConflict;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateLesson extends CreateRecord
{
    protected static string $resource = LessonResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Validate no conflicts
        $this->validateNoConflicts($data);

        return $data;
    }

    protected function validateNoConflicts(array $data): void
    {
        $conflictRule = new NoLessonConflict(
            $data['instructor_id'],
            $data['vehicle_id']
        );

        $validator = validator($data, [
            'start_time' => ['required', $conflictRule],
            'end_time' => ['required', 'after:start_time'],
        ]);

        if ($validator->fails()) {
            throw ValidationException::withMessages($validator->errors()->toArray());
        }
    }
}

