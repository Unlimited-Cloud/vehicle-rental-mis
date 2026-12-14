@extends('layouts.admin_theme.container')

@section('dynamicdata')

<div class="content-header">
    <div class="container-fluid">
        <h1 class="mb-3">
            {{ isset($coupon) ? 'Edit Coupon' : 'Create Coupon' }}
        </h1>
    </div>
</div>

<section class="content">
<div class="container-fluid">

<form action="{{ isset($coupon) ? route('admin.coupons.update',$coupon->id) : route('admin.coupons.store') }}"
      method="POST" enctype="multipart/form-data">

@csrf
@if(isset($coupon)) @method('PUT') @endif

@include('layouts.admin_theme.alert')

<!-- ================= COUPON INFO ================= -->
<div class="card card-primary card-outline mb-4">
    <div class="card-header bg-primary">
        <h3 class="card-title text-white">
            <i class="fas fa-ticket-alt"></i> Coupon Information
        </h3>
    </div>

    <div class="card-body">
        <div class="row">

            <!-- Coupon Number -->
            <div class="col-md-6">
                <div class="form-group">
                    <label>Coupon Number</label>
                    <input type="text" class="form-control"
                           value="{{ $coupon->coupon_number ?? 'Auto Generated (ASH00001)' }}"
                           readonly>
                </div>
            </div>

            <!-- Petrol Pump -->
            <div class="col-md-6">
                <div class="form-group">
                    <label>Petrol Pump *</label>
                    <select name="petrol_pump_id" class="form-control" required>
                        <option value="">Select Petrol Pump</option>
                        @foreach($petrolPumps as $pump)
                            <option value="{{ $pump->id }}"
                                {{ old('petrol_pump_id',$coupon->petrol_pump_id ?? '') == $pump->id ? 'selected' : '' }}>
                                {{ $pump->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Amount -->
            <div class="col-md-6 mt-3">
                <div class="form-group">
                    <label>Amount</label>
                    <input type="number" step="0.01" name="amount" class="form-control"
                           placeholder="Enter amount"
                           value="{{ old('amount',$coupon->amount ?? '') }}">
                </div>
            </div>

            <!-- Fuel Type -->
<div class="col-md-6 mt-3">
    <div class="form-group">
        <label>Fuel Type *</label>
        <select name="fuel_type" class="form-control" required>
            <option value="">Select Fuel</option>
            <option value="diesel" {{ old('fuel_type', $coupon->fuel_type ?? 'diesel') == 'diesel' ? 'selected' : '' }}>Diesel</option>
            <option value="petrol" {{ old('fuel_type', $coupon->fuel_type ?? 'diesel') == 'petrol' ? 'selected' : '' }}>Petrol</option>
        </select>
    </div>
</div>

<!-- Litres -->
<div class="col-md-6 mt-3">
    <div class="form-group">
        <label>Litres *</label>
        <input type="number" step="0.01" min="0" name="litres" class="form-control"
               placeholder="Enter litres"
               value="{{ old('litres', $coupon->litres ?? '') }}" required>
    </div>
</div>

<!-- Coupon Photo -->
<div class="col-md-6 mt-3">
    <div class="form-group">
        <label>Photo of Coupon</label>
        <input type="file" name="coupon_photo" class="form-control-file" accept="image/*">
        @if(isset($coupon) && $coupon->coupon_photo)
            <div class="mt-2">
                <a href="{{ asset($coupon->coupon_photo) }}" target="_blank">
                    <img src="{{ asset($coupon->coupon_photo) }}" alt="Coupon"
                         style="max-height:100px; border:1px solid #ddd; padding:2px;">
                </a>
            </div>
        @endif
    </div>
</div>

<!-- Advance Given -->
{{-- <div class="col-md-6 mt-3">
    <div class="form-group">
        <label>Advance Amount Given? *</label>
        @php $adv = old('advance_given', isset($coupon) ? (int) $coupon->advance_given : 0); @endphp
        <select name="advance_given" id="advance_given" class="form-control" required>
            <option value="0" {{ $adv == 0 ? 'selected' : '' }}>No</option>
            <option value="1" {{ $adv == 1 ? 'selected' : '' }}>Yes</option>
        </select>
    </div>
</div> --}}

<!-- Advance Amount (shown only if Yes) -->
<div class="col-md-6 mt-3">
    <div class="form-group">
        <label>Advance Amount (NPR) (Only if exists)</label>
        <input type="number" step="0.01" min="0" name="advance_amount" id="advance_amount"
               class="form-control" placeholder="Enter amount in NPR"
               value="{{ old('advance_amount', $coupon->advance_amount ?? '') }}">
    </div>
</div>
<!-- Vehicle -->
<div class="col-md-6 mt-3">
    <div class="form-group">
        <label>Vehicle </label>
        <select name="vehicle_id" class="form-control">
            <option value="">Select Vehicle</option>
            @foreach($vehicles as $vehicle)
                <option value="{{ $vehicle->id }}"
                    {{ old('vehicle_id', $coupon->vehicle_id ?? '') == $vehicle->id ? 'selected' : '' }}>
                    {{ $vehicle->vehicle_name ?? $vehicle->imei ?? ('Vehicle #'.$vehicle->id) }}
                </option>
            @endforeach
        </select>
    </div>
</div>
<div class="col-md-6 mt-3">
    <div class="form-group">
        <label>Driver </label>
<select name="driver_id" class="form-control">
    <option value="">Select Driver</option>
    @foreach($drivers as $driver)
        <option value="{{ $driver->id }}"
            {{ old('driver_id', $coupon->driver_id ?? '') == $driver->id ? 'selected' : '' }}>
            {{ $driver->user->name ?? ('Driver #'.$driver->id) }}
        </option>
    @endforeach
</select>
  </div>
</div>

            <!-- Booking -->
            <div class="col-md-6 mt-3">
                <div class="form-group">
                    <label>Booking (Optional)</label>
                    <select name="booking_id" class="form-control">
                        <option value="">Select Booking (Optional)</option>
                        @foreach($bookings as $booking)
                            <option value="{{ $booking->id }}"
                                {{ old('booking_id',$coupon->booking_id ?? '') == $booking->id ? 'selected' : '' }}>
                                Booking #{{ $booking->id }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- ================= SUBMIT ================= -->
<div class="card">
    <div class="card-footer text-right">
        <a href="{{ route('admin.coupons.index') }}" class="btn btn-secondary">
            Back
        </a>

        <button type="submit" class="btn btn-primary">
            {{ isset($coupon) ? 'Update Coupon' : 'Create Coupon' }}
        </button>
    </div>
</div>

</form>

</div>
</section>

@endsection

{{-- <script>
$(function () {
    function toggleAdvance() {
        const yes = $('#advance_given').val() === '1';
        $('#advance_amount_wrap').toggle(yes);
        $('#advance_amount').prop('required', yes);
        if (!yes) $('#advance_amount').val('');
    }
    $('#advance_given').on('change', toggleAdvance);
    toggleAdvance();
});
</script> --}}
