<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Quotation extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'start_date'   => 'date',
        'end_date'     => 'date',
        'payment_date' => 'date',
        'converted_at' => 'datetime',
        'vat'          => 'boolean',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }
    public function driver()
    {
        return $this->belongsTo(CrewProfile::class, 'driver_id');
    }
    public function helper()
    {
        return $this->belongsTo(CrewProfile::class, 'helper_id');
    }
    public function booking()
    {
        return $this->belongsTo(VehicleBooking::class, 'converted_booking_id');
    }

    public function isConverted(): bool
    {
        return !empty($this->converted_booking_id);
    }
}
