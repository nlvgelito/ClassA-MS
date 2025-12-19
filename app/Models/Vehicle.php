<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'make',
        'model',
        'transmission',
        'license_plate',
        'is_active',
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
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the full name of the vehicle (Make + Model)
     */
    public function getFullNameAttribute(): string
    {
        return "{$this->make} {$this->model}";
    }

    /**
     * Get lessons assigned to this vehicle
     */
    public function lessons()
    {
        return $this->hasMany(Lesson::class);
    }

    /**
     * Scope to get only active vehicles
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to filter by transmission type
     */
    public function scopeTransmission($query, string $transmission)
    {
        return $query->where('transmission', $transmission);
    }
}

