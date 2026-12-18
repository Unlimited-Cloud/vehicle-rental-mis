<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IncidentMovement extends Model
{
    protected $table = 'incident_movements';

    protected $fillable = [
        'booking_id',
        'incident_details',
        'police_report_image',
        'incident_location',
        'incident_date',
        'police_station',
        'report_number',
        'remarks',
        'reported_by',
    ];

    protected $casts = [
        'incident_date' => 'datetime',
    ];

    public function movement(): BelongsTo
    {
        return $this->belongsTo(VehicleMoment::class, 'movement_id');
    }

    public function media(): HasMany
    {
        return $this->hasMany(IncidentMovementMedia::class, 'incident_movement_id');
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }
}
