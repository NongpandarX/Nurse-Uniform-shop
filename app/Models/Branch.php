<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'address',
        'lat',
        'lng',
        'geofence_radius_m',
        'geofence_enabled',
        'open_time',
        'close_time',
        'closed_weekdays',
        'grace_minutes',
        'is_active',
        'line_channel_access_token',
        'line_group_id',
        'line_notify_enabled',
    ];

    protected $casts = [
        'lat' => 'float',
        'lng' => 'float',
        'geofence_radius_m' => 'integer',
        'geofence_enabled' => 'boolean',
        'closed_weekdays' => 'array',
        'grace_minutes' => 'integer',
        'is_active' => 'boolean',
        'line_notify_enabled' => 'boolean',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function stockLevels(): HasMany
    {
        return $this->hasMany(StockLevel::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function stockCounts(): HasMany
    {
        return $this->hasMany(StockCount::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function checklistSubmissions(): HasMany
    {
        return $this->hasMany(ChecklistSubmission::class);
    }

    public function dailyClosings(): HasMany
    {
        return $this->hasMany(DailyClosing::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
