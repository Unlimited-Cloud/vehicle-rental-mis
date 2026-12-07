<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GroundHostess extends Model
{

    protected $fillable = [
        'name',
        'phone',
        'email',
        'address',
        'gender',
        'remarks',
        'status',
    ];

    public function vehicleMoments()
    {
        return $this->belongsToMany(
            VehicleMoment::class,
            'vehicle_moments_ground_hostesses',
            'ground_hostess_id',
            'vehicle_moment_id'
        )->withTimestamps();
    }
}
