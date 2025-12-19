<?php

namespace App\Filament\Resources\LessonResource\Pages;

use App\Filament\Resources\LessonResource;
use App\Rules\NoLessonConflict;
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

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Validate no conflicts (excluding current lesson)
        $this->validateNoConflicts($data);

        return $data;
    }

    protected function validateNoConflicts(array $data): void
    {
        $conflictRule = new NoLessonConflict(
            $data['instructor_id'],
            $data['vehicle_id'],
            $this->record->id // Exclude current lesson from conflict check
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

