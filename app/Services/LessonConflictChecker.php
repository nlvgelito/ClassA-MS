<?php

namespace App\Services;

use App\Models\Lesson;
use Carbon\Carbon;

class LessonConflictChecker
{
    /**
     * Travel buffer time in minutes between lessons
     */
    private const TRAVEL_BUFFER_MINUTES = 15;

    /**
     * Check if instructor is available during the requested time
     *
     * @param int $instructorId
     * @param Carbon $startTime
     * @param Carbon $endTime
     * @param int|null $excludeLessonId Lesson ID to exclude from conflict check (for updates)
     * @return array ['available' => bool, 'conflicts' => array]
     */
    public function checkInstructorAvailability(
        int $instructorId,
        Carbon $startTime,
        Carbon $endTime,
        ?int $excludeLessonId = null
    ): array {
        // Apply travel buffer
        $bufferedStartTime = $startTime->copy()->subMinutes(self::TRAVEL_BUFFER_MINUTES);
        $bufferedEndTime = $endTime->copy()->addMinutes(self::TRAVEL_BUFFER_MINUTES);

        $query = Lesson::forInstructor($instructorId)
            ->where(function ($q) use ($bufferedStartTime, $bufferedEndTime) {
                $q->whereBetween('start_time', [$bufferedStartTime, $bufferedEndTime])
                    ->orWhereBetween('end_time', [$bufferedStartTime, $bufferedEndTime])
                    ->orWhere(function ($q2) use ($bufferedStartTime, $bufferedEndTime) {
                        $q2->where('start_time', '<=', $bufferedStartTime)
                            ->where('end_time', '>=', $bufferedEndTime);
                    });
            })
            ->whereIn('status', ['pending', 'confirmed']); // Only check active lessons

        if ($excludeLessonId) {
            $query->where('id', '!=', $excludeLessonId);
        }

        $conflicts = $query->get();

        return [
            'available' => $conflicts->isEmpty(),
            'conflicts' => $conflicts->toArray(),
        ];
    }

    /**
     * Check if vehicle is available during the requested time
     *
     * @param int $vehicleId
     * @param Carbon $startTime
     * @param Carbon $endTime
     * @param int|null $excludeLessonId Lesson ID to exclude from conflict check (for updates)
     * @return array ['available' => bool, 'conflicts' => array]
     */
    public function checkVehicleAvailability(
        int $vehicleId,
        Carbon $startTime,
        Carbon $endTime,
        ?int $excludeLessonId = null
    ): array {
        // Apply travel buffer
        $bufferedStartTime = $startTime->copy()->subMinutes(self::TRAVEL_BUFFER_MINUTES);
        $bufferedEndTime = $endTime->copy()->addMinutes(self::TRAVEL_BUFFER_MINUTES);

        $query = Lesson::forVehicle($vehicleId)
            ->where(function ($q) use ($bufferedStartTime, $bufferedEndTime) {
                $q->whereBetween('start_time', [$bufferedStartTime, $bufferedEndTime])
                    ->orWhereBetween('end_time', [$bufferedStartTime, $bufferedEndTime])
                    ->orWhere(function ($q2) use ($bufferedStartTime, $bufferedEndTime) {
                        $q2->where('start_time', '<=', $bufferedStartTime)
                            ->where('end_time', '>=', $bufferedEndTime);
                    });
            })
            ->whereIn('status', ['pending', 'confirmed']); // Only check active lessons

        if ($excludeLessonId) {
            $query->where('id', '!=', $excludeLessonId);
        }

        $conflicts = $query->get();

        return [
            'available' => $conflicts->isEmpty(),
            'conflicts' => $conflicts->toArray(),
        ];
    }

    /**
     * Check both instructor and vehicle availability
     *
     * @param int $instructorId
     * @param int|null $vehicleId Vehicle ID (null for theoretical lessons)
     * @param Carbon $startTime
     * @param Carbon $endTime
     * @param int|null $excludeLessonId
     * @return array ['available' => bool, 'instructor_available' => bool, 'vehicle_available' => bool, 'conflicts' => array]
     */
    public function checkAvailability(
        int $instructorId,
        ?int $vehicleId,
        Carbon $startTime,
        Carbon $endTime,
        ?int $excludeLessonId = null
    ): array {
        $instructorCheck = $this->checkInstructorAvailability($instructorId, $startTime, $endTime, $excludeLessonId);
        
        // Only check vehicle if provided (practical lessons)
        $vehicleAvailable = true;
        $vehicleConflicts = [];
        if ($vehicleId !== null) {
            $vehicleCheck = $this->checkVehicleAvailability($vehicleId, $startTime, $endTime, $excludeLessonId);
            $vehicleAvailable = $vehicleCheck['available'];
            $vehicleConflicts = $vehicleCheck['conflicts'];
        }

        $available = $instructorCheck['available'] && $vehicleAvailable;

        return [
            'available' => $available,
            'instructor_available' => $instructorCheck['available'],
            'vehicle_available' => $vehicleAvailable,
            'instructor_conflicts' => $instructorCheck['conflicts'],
            'vehicle_conflicts' => $vehicleConflicts,
        ];
    }

    /**
     * Get travel buffer time in minutes
     */
    public static function getTravelBufferMinutes(): int
    {
        return self::TRAVEL_BUFFER_MINUTES;
    }
}

