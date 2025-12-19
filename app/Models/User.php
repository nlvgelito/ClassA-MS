<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'address',
        'preferred_transmission',
        'working_hours_start',
        'working_hours_end',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'working_hours_start' => 'datetime:H:i',
            'working_hours_end' => 'datetime:H:i',
        ];
    }

    /**
     * Determine if the user can access the Filament panel.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        // Admin panel: only admin and instructor
        if ($panel->getId() === 'admin') {
            return $this->isAdmin() || $this->isInstructor();
        }

        // Instructor panel: only instructors
        if ($panel->getId() === 'instructor') {
            return $this->isInstructor();
        }

        // Student panel: only students
        if ($panel->getId() === 'student') {
            return $this->isStudent();
        }

        return false;
    }

    /**
     * Check if user is an admin
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Check if user is an instructor
     */
    public function isInstructor(): bool
    {
        return $this->role === 'instructor';
    }

    /**
     * Check if user is a student
     */
    public function isStudent(): bool
    {
        return $this->role === 'student';
    }

    /**
     * Get lessons where this user is the student
     */
    public function studentLessons()
    {
        return $this->hasMany(Lesson::class, 'student_id');
    }

    /**
     * Get lessons where this user is the instructor
     */
    public function instructorLessons()
    {
        return $this->hasMany(Lesson::class, 'instructor_id');
    }

    /**
     * Get all lessons for this user (as student or instructor)
     */
    public function lessons()
    {
        if ($this->isStudent()) {
            return $this->studentLessons();
        }
        
        if ($this->isInstructor()) {
            return $this->instructorLessons();
        }

        return Lesson::query();
    }
}

