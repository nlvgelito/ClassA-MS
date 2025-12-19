<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Lesson extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'lesson_type',
        'student_id',
        'instructor_id',
        'vehicle_id',
        'start_time',
        'end_time',
        'status',
        'notes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_time' => 'datetime',
            'end_time' => 'datetime',
        ];
    }

    /**
     * Get the student for this lesson (for practical lessons)
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    /**
     * Get all students for this lesson (for theoretical lessons)
     */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'lesson_student', 'lesson_id', 'student_id')
            ->where('role', 'student')
            ->withTimestamps();
    }

    /**
     * Get the instructor for this lesson
     */
    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    /**
     * Get the vehicle for this lesson (for practical lessons)
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * Check if this is a theoretical lesson
     */
    public function isTheoretical(): bool
    {
        return $this->lesson_type === 'theoretical';
    }

    /**
     * Check if this is a practical lesson
     */
    public function isPractical(): bool
    {
        return $this->lesson_type === 'practical';
    }

    /**
     * Scope to filter lessons by status
     */
    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope to filter lessons by date range
     */
    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('start_time', [$startDate, $endDate]);
    }

    /**
     * Scope to filter lessons for a specific instructor
     */
    public function scopeForInstructor($query, int $instructorId)
    {
        return $query->where('instructor_id', $instructorId);
    }

    /**
     * Scope to filter lessons for a specific vehicle
     */
    public function scopeForVehicle($query, int $vehicleId)
    {
        return $query->where('vehicle_id', $vehicleId);
    }

    /**
     * Scope to filter lessons for a specific student
     * Handles both practical (student_id) and theoretical (pivot table) lessons
     */
    public function scopeForStudent($query, int $studentId)
    {
        return $query->where(function ($q) use ($studentId) {
            // Practical lessons
            $q->where('student_id', $studentId)
                // Theoretical lessons
                ->orWhereHas('students', function ($q2) use ($studentId) {
                    $q2->where('users.id', $studentId);
                });
        });
    }

    /**
     * Scope to filter lessons by type
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('lesson_type', $type);
    }

    /**
     * Check if lesson overlaps with given time range
     */
    public function overlapsWith($startTime, $endTime): bool
    {
        return $this->start_time < $endTime && $this->end_time > $startTime;
    }

    /**
     * Get the duration of the lesson in minutes
     */
    public function getDurationInMinutesAttribute(): int
    {
        return $this->start_time->diffInMinutes($this->end_time);
    }
}

