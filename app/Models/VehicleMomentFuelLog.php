<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleMomentFuelLog extends Model
{
    protected $table = 'vehicle_moment_fuel_logs';

    protected $fillable = [
        'vehicle_moment_id',
        'logged_at',
        'fuel_type',
        'litres',
        'rate_per_litre',
        'odometer_before',
        'odometer_before_image',
        'odometer_after',
        'odometer_after_image',
        'pump_meter_before',
        'pump_meter_before_image',
        'pump_meter_after',
        'pump_meter_after_image',
        'bill_image',
        'coupon_image',
        'fuel_amount',
        'charging_kwh',
        'charging_amount',
        'charging_station',
        'charging_receipt_image',
        'parking_amount',
        'parking_ticket_image',
        'other_amount',
        'other_remarks',
        'remarks',
        'petrol_pump_id',
        'fuel_meter_before_image',
        'fuel_meter_after_image',
        'vehicle_id',
        'driver_id',
    ];

    protected $casts = [
        'logged_at' => 'datetime',
    ];

    protected $appends = [
        'bill_image_url',
        'coupon_image_url',
        'odometer_before_image_url',
        'odometer_after_image_url',
        'pump_meter_before_image_url',
        'pump_meter_after_image_url',
        'charging_receipt_image_url',
        'parking_ticket_image_url',
        'fuel_meter_before_image_url',
        'fuel_meter_after_image_url',
    ];

    public function vehicleMoment(): BelongsTo
    {
        return $this->belongsTo(VehicleMoment::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(CrewProfile::class, 'driver_id');
    }
    public function isEv(): bool
    {
        return $this->fuel_type === 'ev';
    }



    private function imgUrl($path)
    {
        return $path ? asset($path) : null;
    }

    public function getBillImageUrlAttribute()
    {
        return $this->imgUrl($this->bill_image);
    }
    public function getCouponImageUrlAttribute()
    {
        return $this->imgUrl($this->coupon_image);
    }
    public function getOdometerBeforeImageUrlAttribute()
    {
        return $this->imgUrl($this->odometer_before_image);
    }
    public function getOdometerAfterImageUrlAttribute()
    {
        return $this->imgUrl($this->odometer_after_image);
    }
    public function getPumpMeterBeforeImageUrlAttribute()
    {
        return $this->imgUrl($this->pump_meter_before_image);
    }
    public function getPumpMeterAfterImageUrlAttribute()
    {
        return $this->imgUrl($this->pump_meter_after_image);
    }
    public function getChargingReceiptImageUrlAttribute()
    {
        return $this->imgUrl($this->charging_receipt_image);
    }
    public function getParkingTicketImageUrlAttribute()
    {
        return $this->imgUrl($this->parking_ticket_image);
    }
    public function getFuelMeterBeforeImageUrlAttribute()
    {
        return $this->imgUrl($this->fuel_meter_before_image);
    }
    public function getFuelMeterAfterImageUrlAttribute()
    {
        return $this->imgUrl($this->fuel_meter_after_image);
    }
}
