<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Service extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'duration_minutes',
        'cleanup_break_minutes',
        'max_clients_per_slot',
        'booking_window_days',
        'is_active',
    ];

    public function schedules(): HasMany
    {
        return $this->hasMany(ServiceSchedule::class);
    }

    public function breaks(): HasMany
    {
        return $this->hasMany(ServiceBreak::class);
    }

    public function holidays(): BelongsToMany
    {
        return $this->belongsToMany(Holiday::class, 'service_holidays');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function getScheduleForDay(int $dayOfWeek): ?ServiceSchedule
    {
        return $this->schedules()->where('day_of_week', $dayOfWeek)->first();
    }
}