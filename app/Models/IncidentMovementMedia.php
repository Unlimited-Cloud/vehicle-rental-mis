<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncidentMovementMedia extends Model
{
    protected $table = 'incident_movement_media';

    protected $fillable = [
        'incident_booking_id',
        'media_type',
        'media_path',
        'original_name',
        'file_size',
        'mime_type',
    ];

    public function incidentMovement(): BelongsTo
    {
        return $this->belongsTo(IncidentMovement::class, 'incident_booking_id');
    }
}
