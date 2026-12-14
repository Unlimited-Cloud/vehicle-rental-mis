@extends('layouts.admin_theme.container')

@section('dynamicdata')

@php
// ---------- helpers ----------
$fmt = function ($d, $f = 'd M, Y h:i A') {
return $d ? \Carbon\Carbon::parse($d)->format($f) : 'N/A';
};
$num = function ($v, $dec = 2) {
return ($v !== null && $v !== '') ? number_format((float) $v, $dec) : 'N/A';
};

// ---------- distances ----------
$depotKm = $moment->depot_departure_km;
$pickupKm = $moment->pickup_arrival_km;
$dropKm = $moment->dropoff_km;

$totalKm = ($dropKm !== null && $depotKm !== null) ? $dropKm - $depotKm : null;
$legToPickup = ($pickupKm !== null && $depotKm !== null) ? $pickupKm - $depotKm : null;
$legPickupToDrop = ($dropKm !== null && $pickupKm !== null) ? $dropKm - $pickupKm : null;

// ---------- journey stages ----------
$stages = [
[
'title' => 'Depot Departure',
'icon' => 'fa-warehouse',
'color' => 'info',
'dt' => $moment->depot_departure_datetime ?? null,
'actual' => $moment->depot_departure_actual_datetime ?? null,
'km' => $depotKm,
'image' => $moment->depot_departure_image ?? null,
'comments' => $moment->depot_departure_comments ?? null,
],
[
'title' => 'Pickup Arrival',
'icon' => 'fa-map-marker-alt',
'color' => 'primary',
'dt' => $moment->pickup_arrival_datetime ?? null,
'actual' => $moment->pickup_arrival_actual_datetime ?? null,
'km' => $pickupKm,
'image' => $moment->pickup_arrival_image ?? null,
'comments' => $moment->pickup_arrival_comments ?? null,
],
[
'title' => 'Drop Off',
'icon' => 'fa-flag-checkered',
'color' => 'success',
'dt' => $moment->dropoff_datetime ?? null,
'actual' => $moment->dropoff_actual_datetime ?? null,
'km' => $dropKm,
'image' => $moment->dropoff_image ?? null,
'comments' => $moment->dropoff_comments ?? null,
],
];

// ---------- fuel image labels ----------
$fuelImageLabels = [
'odometer_before_image' => 'Odometer Before',
'odometer_after_image' => 'Odometer After',
'pump_meter_before_image' => 'Pump Meter Before',
'pump_meter_after_image' => 'Pump Meter After',
'bill_image' => 'Fuel Bill',
'coupon_image' => 'Coupon',
'charging_receipt_image' => 'Charging Receipt',
'parking_ticket_image' => 'Parking Ticket',
];

// ---------- gallery of every image ----------
$gallery = [];
foreach ($stages as $s) {
if (!empty($s['image'])) {
$gallery[] = ['group' => 'Journey', 'label' => $s['title'], 'path' => $s['image']];
}
}
if (!empty($moment->incident_image)) {
$gallery[] = ['group' => 'Incident', 'label' => 'Incident Photo', 'path' => $moment->incident_image];
}
foreach ($fuelLogs as $i => $log) {
foreach ($fuelImageLabels as $col => $label) {
if (!empty($log->$col)) {
$gallery[] = ['group' => 'Fuel / Charging #' . ($i + 1), 'label' => $label, 'path' => $log->$col];
}
}
}

$expensesTotal = $fuelTotals['grand'] + (float) ($moment->expenses ?? 0);
@endphp

<div class="content-header">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center">
            <h1 class="m-0">
                <i class="fas fa-history"></i> Vehicle Movement Report
                <small class="text-muted">#{{ $moment->id }}</small>
            </h1>
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('admin.vehicle_moments.index') }}">Vehicle Movements</a></li>
                <li class="breadcrumb-item active">Details</li>
            </ol>
        </div>
    </div>
</div>

<section class="content">
    <div class="container-fluid">

        @include('layouts.admin_theme.alert')

        <div class="row mb-3 no-print">
            <div class="col-12 text-right">
                <button type="button" class="btn btn-outline-dark" onclick="window.print()">
                    <i class="fas fa-print"></i> Print Report
                </button>
                <a href="{{ route('admin.vehicle_moments.edit', $moment->id) }}" class="btn btn-primary">
                    <i class="fas fa-edit"></i> Edit Movement
                </a>
                <a href="{{ route('admin.vehicle_moments.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
            </div>
        </div>

        <div class="card card-primary card-outline card-tabs">
            <div class="card-header p-0 pt-1 border-bottom-0 no-print">
                <ul class="nav nav-tabs" id="momentTabs" role="tablist">
                    <li class="nav-item"><a class="nav-link active" data-toggle="pill" href="#overview" role="tab"><i class="fas fa-info-circle"></i> Overview</a></li>
                    <li class="nav-item"><a class="nav-link" data-toggle="pill" href="#booking" role="tab"><i class="fas fa-book"></i> Booking</a></li>
                    <li class="nav-item"><a class="nav-link" data-toggle="pill" href="#journey" role="tab"><i class="fas fa-route"></i> Journey</a></li>
                    <li class="nav-item"><a class="nav-link" data-toggle="pill" href="#fuelexpenses" role="tab"><i class="fas fa-gas-pump"></i> Fuel &amp; Expenses</a></li>
                    <li class="nav-item"><a class="nav-link" data-toggle="pill" href="#crewguests" role="tab"><i class="fas fa-users"></i> Crew &amp; Guests</a></li>
                    <li class="nav-item"><a class="nav-link" data-toggle="pill" href="#questionnaire" role="tab"><i class="fas fa-clipboard-list"></i> Questionnaire</a></li>
                    <li class="nav-item"><a class="nav-link" data-toggle="pill" href="#incident" role="tab"><i class="fas fa-exclamation-triangle"></i> Incident</a></li>
                    <li class="nav-item"><a class="nav-link" data-toggle="pill" href="#images" role="tab"><i class="fas fa-images"></i> All Images <span class="badge badge-secondary">{{ count($gallery) }}</span></a></li>
                </ul>
            </div>

            <div class="card-body">
                <div class="tab-content">

                    <!-- ================= OVERVIEW TAB ================= -->
                    <div class="tab-pane fade show active" id="overview" role="tabpanel">

                        <div class="row">
                            <div class="col-lg-3 col-6">
                                <div class="small-box bg-info">
                                    <div class="inner">
                                        <h3>{{ $totalKm !== null ? number_format($totalKm, 1) . ' km' : 'N/A' }}</h3>
                                        <p>Total Distance</p>
                                    </div>
                                    <div class="icon"><i class="fas fa-road"></i></div>
                                </div>
                            </div>
                            <div class="col-lg-3 col-6">
                                <div class="small-box bg-success">
                                    <div class="inner">
                                        <h3>{{ $fmt($moment->depot_departure_datetime, 'd M') }}</h3>
                                        <p>Departed Depot</p>
                                    </div>
                                    <div class="icon"><i class="fas fa-calendar-alt"></i></div>
                                </div>
                            </div>
                            <div class="col-lg-3 col-6">
                                <div class="small-box bg-warning">
                                    <div class="inner">
                                        <h3>{{ $fmt($moment->dropoff_datetime, 'd M') }}</h3>
                                        <p>Dropped Off</p>
                                    </div>
                                    <div class="icon"><i class="fas fa-calendar-check"></i></div>
                                </div>
                            </div>
                            <div class="col-lg-3 col-6">
                                <div class="small-box {{ $moment->has_incident ? 'bg-danger' : 'bg-secondary' }}">
                                    <div class="inner">
                                        <h3>{{ $moment->has_incident ? 'Yes' : 'No' }}</h3>
                                        <p>Incident</p>
                                    </div>
                                    <div class="icon"><i class="fas fa-exclamation-circle"></i></div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-lg-3 col-6">
                                <div class="small-box bg-primary">
                                    <div class="inner">
                                        <h3>{{ $moment->pax ?? 0 }}</h3>
                                        <p>Passengers (Pax)</p>
                                    </div>
                                    <div class="icon"><i class="fas fa-user-friends"></i></div>
                                </div>
                            </div>
                            <div class="col-lg-3 col-6">
                                <div class="small-box bg-teal">
                                    <div class="inner">
                                        <h3>Rs. {{ number_format($fuelTotals['fuel_amount'] + $fuelTotals['charging_amount'], 0) }}</h3>
                                        <p>Fuel / Charging Cost</p>
                                    </div>
                                    <div class="icon"><i class="fas fa-gas-pump"></i></div>
                                </div>
                            </div>
                            <div class="col-lg-3 col-6">
                                <div class="small-box bg-orange">
                                    <div class="inner">
                                        <h3>Rs. {{ number_format($fuelTotals['parking'] + $fuelTotals['other'], 0) }}</h3>
                                        <p>Parking &amp; Other</p>
                                    </div>
                                    <div class="icon"><i class="fas fa-parking"></i></div>
                                </div>
                            </div>
                            <div class="col-lg-3 col-6">
                                <div class="small-box bg-dark">
                                    <div class="inner">
                                        <h3>Rs. {{ number_format($moment->expenses ?? 0, 0) }}</h3>
                                        <p>Trip Expenses</p>
                                    </div>
                                    <div class="icon"><i class="fas fa-wallet"></i></div>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-2">
                            <div class="col-md-6">
                                <div class="card card-outline card-primary">
                                    <div class="card-header bg-primary text-white">
                                        <h3 class="card-title"><i class="fas fa-file-alt"></i> File &amp; Customer</h3>
                                    </div>
                                    <div class="card-body">
                                        <table class="table table-borderless table-sm mb-0">
                                            <tr>
                                                <th width="160">File No.:</th>
                                                <td><span class="badge badge-info p-2">#{{ $moment->file_no ?? 'N/A' }}</span></td>
                                            </tr>
                                            <tr>
                                                <th>Customer:</th>
                                                <td><i class="fas fa-user text-primary"></i> {{ $moment->customer_name ?? 'N/A' }}</td>
                                            </tr>
                                            <tr>
                                                <th>Passenger:</th>
                                                <td><i class="fas fa-user-tie text-info"></i> {{ $moment->passenger ?? 'N/A' }}</td>
                                            </tr>
                                            <tr>
                                                <th>No. of People (Booked):</th>
                                                <td><span class="badge badge-info">{{ $moment->no_of_people ?? '0' }}</span></td>
                                            </tr>
                                            <tr>
                                                <th>Pax (Actual):</th>
                                                <td><span class="badge badge-primary">{{ $moment->pax ?? '0' }}</span></td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="card card-outline card-success">
                                    <div class="card-header bg-success text-white">
                                        <h3 class="card-title"><i class="fas fa-route"></i> Trip Information</h3>
                                    </div>
                                    <div class="card-body">
                                        <table class="table table-borderless table-sm mb-0">
                                            <tr>
                                                <th width="160">Trip Category:</th>
                                                <td>{{ $moment->trip_category_name ?? 'N/A' }}</td>
                                            </tr>
                                            <tr>
                                                <th>Trip Route:</th>
                                                <td>{{ $moment->trip_route_name ?? 'N/A' }}</td>
                                            </tr>
                                            <tr>
                                                <th>Pickup Point:</th>
                                                <td><i class="fas fa-map-marker-alt text-danger"></i> {{ $moment->from_destination ?? 'N/A' }}</td>
                                            </tr>
                                            <tr>
                                                <th>Drop Location:</th>
                                                <td><i class="fas fa-flag-checkered text-success"></i> {{ $moment->to_destination ?? 'N/A' }}</td>
                                            </tr>
                                            <tr>
                                                <th>Booking Start:</th>
                                                <td>{{ $fmt($moment->start_date) }}</td>
                                            </tr>
                                            <tr>
                                                <th>Booking End:</th>
                                                <td>{{ $fmt($moment->end_date) }}</td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-2">
                            <div class="col-md-6">
                                <div class="card card-outline card-warning">
                                    <div class="card-header bg-warning text-white">
                                        <h3 class="card-title"><i class="fas fa-truck"></i> Vehicle &amp; Crew</h3>
                                    </div>
                                    <div class="card-body">
                                        <table class="table table-borderless table-sm mb-0">
                                            <tr>
                                                <th width="160">Vehicle:</th>
                                                <td><strong>{{ $moment->vehicle_name ?? 'N/A' }}</strong></td>
                                            </tr>
                                            <tr>
                                                <th>Vehicle No.:</th>
                                                <td>{{ $moment->vehicle_no ?? 'N/A' }}</td>
                                            </tr>
                                            <tr>
                                                <th>Signage:</th>
                                                <td>{{ $moment->signage_information ?? 'N/A' }}</td>
                                            </tr>
                                            <tr>
                                                <th>Driver:</th>
                                                <td><i class="fas fa-user text-info"></i> {{ $moment->driver_name ?? 'N/A' }}</td>
                                            </tr>
                                            <tr>
                                                <th>Helper:</th>
                                                <td><i class="fas fa-user-friends text-success"></i> {{ $moment->helper_name ?? 'N/A' }}</td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="card card-outline card-info">
                                    <div class="card-header bg-info text-white">
                                        <h3 class="card-title"><i class="fas fa-users"></i> Guides &amp; Ground Hostesses</h3>
                                    </div>
                                    <div class="card-body">
                                        <p class="mb-1"><strong>Guides:</strong></p>
                                        <p>
                                            @forelse($guides as $g)
                                            <span class="badge badge-primary p-2 mr-1"><i class="fas fa-user-tag"></i> {{ $g->name }}</span>
                                            @empty
                                            <span class="text-muted">None assigned</span>
                                            @endforelse
                                        </p>
                                        <p class="mb-1"><strong>Ground Hostesses:</strong></p>
                                        <p class="mb-0">
                                            @forelse($groundHostesses as $gh)
                                            <span class="badge badge-success p-2 mr-1"><i class="fas fa-user-tag"></i> {{ $gh->name }}</span>
                                            @empty
                                            <span class="text-muted">None assigned</span>
                                            @endforelse
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-2">
                            <div class="col-md-6">
                                <div class="card card-outline card-secondary">
                                    <div class="card-header bg-secondary text-white">
                                        <h3 class="card-title"><i class="fas fa-sticky-note"></i> Notes &amp; Expenses</h3>
                                    </div>
                                    <div class="card-body">
                                        <table class="table table-borderless table-sm mb-0">
                                            <tr>
                                                <th width="160">Expenses:</th>
                                                <td>Rs. {{ $num($moment->expenses) }}</td>
                                            </tr>
                                            <tr>
                                                <th>Expense Remarks:</th>
                                                <td>{!! nl2br(e($moment->expenses_remarks ?? 'N/A')) !!}</td>
                                            </tr>
                                            <tr>
                                                <th>Notes:</th>
                                                <td>{!! nl2br(e($moment->notes ?? 'No notes')) !!}</td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="card card-outline card-info">
                                    <div class="card-header bg-info text-white">
                                        <h3 class="card-title"><i class="fas fa-hashtag"></i> Booking Reference</h3>
                                    </div>
                                    <div class="card-body">
                                        <table class="table table-borderless table-sm mb-0">
                                            <tr>
                                                <th width="160">Booking ID:</th>
                                                <td>
                                                    <a href="{{ route('admin.vehicle_bookings.show', $moment->booking_id) }}" class="btn btn-sm btn-primary">
                                                        <i class="fas fa-external-link-alt"></i> #{{ $moment->booking_id }}
                                                    </a>
                                                </td>
                                            </tr>
                                            <tr>
                                                <th>Booking Status:</th>
                                                <td><span class="badge badge-info p-2">{{ ucfirst($moment->booking_status ?? 'N/A') }}</span></td>
                                            </tr>
                                            <tr>
                                                <th>Booking Date:</th>
                                                <td>{{ $fmt($moment->booking_date, 'd M, Y') }}</td>
                                            </tr>
                                            <tr>
                                                <th>Report Created:</th>
                                                <td>{{ $fmt($moment->created_at) }}</td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ================= BOOKING TAB ================= -->
                    <div class="tab-pane fade" id="booking" role="tabpanel">
                        <div class="card card-outline card-primary">
                            <div class="card-header bg-primary text-white">
                                <h3 class="card-title"><i class="fas fa-receipt"></i> Complete Booking Details</h3>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h5 class="text-primary border-bottom pb-2"><i class="fas fa-user-circle"></i> Customer &amp; File</h5>
                                        <table class="table table-sm">
                                            <tr>
                                                <th width="150">File No.:</th>
                                                <td><span class="badge badge-info p-2">#{{ $moment->file_no ?? 'N/A' }}</span></td>
                                            </tr>
                                            <tr>
                                                <th>Customer:</th>
                                                <td>{{ $moment->customer_name ?? 'N/A' }}</td>
                                            </tr>
                                            <tr>
                                                <th>Passenger:</th>
                                                <td>{{ $moment->passenger ?? 'N/A' }}</td>
                                            </tr>
                                            <tr>
                                                <th>No. of People:</th>
                                                <td>{{ $moment->no_of_people ?? '0' }}</td>
                                            </tr>
                                        </table>
                                    </div>
                                    <div class="col-md-6">
                                        <h5 class="text-success border-bottom pb-2"><i class="fas fa-calendar-alt"></i> Trip Information</h5>
                                        <table class="table table-sm">
                                            <tr>
                                                <th width="150">Trip Category:</th>
                                                <td>{{ $moment->trip_category_name ?? 'N/A' }}</td>
                                            </tr>
                                            <tr>
                                                <th>Trip Route:</th>
                                                <td>{{ $moment->trip_route_name ?? 'N/A' }}</td>
                                            </tr>
                                            <tr>
                                                <th>Pickup:</th>
                                                <td>{{ $moment->from_destination ?? 'N/A' }}</td>
                                            </tr>
                                            <tr>
                                                <th>Drop:</th>
                                                <td>{{ $moment->to_destination ?? 'N/A' }}</td>
                                            </tr>
                                            <tr>
                                                <th>Start Date:</th>
                                                <td>{{ $fmt($moment->start_date) }}</td>
                                            </tr>
                                            <tr>
                                                <th>End Date:</th>
                                                <td>{{ $fmt($moment->end_date) }}</td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>

                                <div class="row mt-4">
                                    <div class="col-md-6">
                                        <h5 class="text-warning border-bottom pb-2"><i class="fas fa-tag"></i> Pricing</h5>
                                        <table class="table table-sm">
                                            <tr>
                                                <th width="150">Rate Per Day:</th>
                                                <td>Rs. {{ number_format($moment->rate_per_day ?? 0, 2) }}</td>
                                            </tr>
                                            <tr>
                                                <th>Sub Total:</th>
                                                <td>Rs. {{ number_format($moment->sub_total ?? 0, 2) }}</td>
                                            </tr>
                                            <tr>
                                                <th>Tax ({{ $moment->tax_amount_type ?? 'N/A' }}):</th>
                                                <td>Rs. {{ number_format($moment->tax ?? 0, 2) }}</td>
                                            </tr>
                                            <tr>
                                                <th>Discount ({{ $moment->discount_amount_type ?? 'N/A' }}):</th>
                                                <td>Rs. {{ number_format($moment->discount ?? 0, 2) }}</td>
                                            </tr>
                                            <tr class="bg-light">
                                                <th>Total Amount:</th>
                                                <td class="font-weight-bold text-danger">Rs. {{ number_format($moment->total_amount ?? 0, 2) }}</td>
                                            </tr>
                                        </table>
                                    </div>
                                    <div class="col-md-6">
                                        <h5 class="text-info border-bottom pb-2"><i class="fas fa-clock"></i> Timeline</h5>
                                        <table class="table table-sm">
                                            <tr>
                                                <th width="150">Booking ID:</th>
                                                <td>#{{ $moment->booking_id ?? 'N/A' }}</td>
                                            </tr>
                                            <tr>
                                                <th>Booking Date:</th>
                                                <td>{{ $fmt($moment->booking_date) }}</td>
                                            </tr>
                                            <tr>
                                                <th>Report Created:</th>
                                                <td>{{ $fmt($moment->created_at) }}</td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ================= JOURNEY TAB ================= -->
                    <div class="tab-pane fade" id="journey" role="tabpanel">

                        <div class="row">
                            @foreach($stages as $stage)
                            <div class="col-lg-4 col-md-6">
                                <div class="card card-outline card-{{ $stage['color'] }} h-100">
                                    <div class="card-header bg-{{ $stage['color'] }} text-white">
                                        <h3 class="card-title"><i class="fas {{ $stage['icon'] }}"></i> {{ $stage['title'] }}</h3>
                                    </div>
                                    <div class="card-body">
                                        <table class="table table-borderless table-sm">
                                            <tr>
                                                <th width="120">Date &amp; Time:</th>
                                                <td>{{ $fmt($stage['dt']) }}</td>
                                            </tr>
                                            <tr>
                                                <th>Logged At:</th>
                                                <td><small class="text-muted">{{ $fmt($stage['actual']) }}</small></td>
                                            </tr>
                                            <tr>
                                                <th>Odometer:</th>
                                                <td>
                                                    @if($stage['km'] !== null)
                                                    <span class="badge badge-{{ $stage['color'] }} p-2">{{ number_format($stage['km'], 1) }} km</span>
                                                    @else
                                                    <span class="text-muted">N/A</span>
                                                    @endif
                                                </td>
                                            </tr>
                                            <tr>
                                                <th>Comments:</th>
                                                <td>{!! nl2br(e($stage['comments'] ?: 'No comments')) !!}</td>
                                            </tr>
                                        </table>

                                        @if($stage['image'])
                                        <a href="{{ asset($stage['image']) }}" target="_blank">
                                            <img src="{{ asset($stage['image']) }}" alt="{{ $stage['title'] }}" class="img-fluid img-thumbnail w-100" style="max-height:220px;object-fit:cover;">
                                        </a>
                                        @else
                                        <div class="bg-light p-4 rounded text-center text-muted">
                                            <i class="fas fa-camera fa-2x"></i>
                                            <p class="mb-0 mt-2">No image</p>
                                        </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>

                        <div class="row mt-3">
                            <div class="col-md-6">
                                <div class="card card-outline card-dark">
                                    <div class="card-header bg-dark text-white">
                                        <h3 class="card-title"><i class="fas fa-ruler"></i> Distance Summary</h3>
                                    </div>
                                    <div class="card-body">
                                        <table class="table table-sm mb-0">
                                            <tr>
                                                <th width="220">Depot &rarr; Pickup:</th>
                                                <td>{{ $legToPickup !== null ? number_format($legToPickup, 1) . ' km' : 'N/A' }}</td>
                                            </tr>
                                            <tr>
                                                <th>Pickup &rarr; Drop Off:</th>
                                                <td>{{ $legPickupToDrop !== null ? number_format($legPickupToDrop, 1) . ' km' : 'N/A' }}</td>
                                            </tr>
                                            <tr class="bg-light">
                                                <th>Total (Depot &rarr; Drop Off):</th>
                                                <td class="font-weight-bold">{{ $totalKm !== null ? number_format($totalKm, 1) . ' km' : 'N/A' }}</td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="card card-outline card-secondary">
                                    <div class="card-header bg-secondary text-white">
                                        <h3 class="card-title"><i class="fas fa-undo-alt"></i> Estimated Return</h3>
                                    </div>
                                    <div class="card-body">
                                        <table class="table table-sm mb-0">
                                            <tr>
                                                <th width="220">Return to Depot:</th>
                                                <td>
                                                    {{ $num($moment->estimated_return_to_depot_km ?? null, 1) }} km
                                                    &middot; {{ $moment->estimated_return_to_depot_minutes ?? 'N/A' }} min
                                                </td>
                                            </tr>
                                            <tr>
                                                <th>Return to Pickup:</th>
                                                <td>
                                                    {{ $num($moment->estimated_return_to_pickup_km ?? null, 1) }} km
                                                    &middot; {{ $moment->estimated_return_to_pickup_minutes ?? 'N/A' }} min
                                                </td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ================= FUEL & EXPENSES TAB ================= -->
                    <div class="tab-pane fade" id="fuelexpenses" role="tabpanel">

                        <div class="row">
                            <div class="col-lg-2 col-6">
                                <div class="info-box bg-light">
                                    <div class="info-box-content">
                                        <span class="info-box-text">Fuel</span>
                                        <span class="info-box-number">Rs. {{ number_format($fuelTotals['fuel_amount'], 2) }}</span>
                                        <small>{{ number_format($fuelTotals['litres'], 2) }} L</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-2 col-6">
                                <div class="info-box bg-light">
                                    <div class="info-box-content">
                                        <span class="info-box-text">EV Charging</span>
                                        <span class="info-box-number">Rs. {{ number_format($fuelTotals['charging_amount'], 2) }}</span>
                                        <small>{{ number_format($fuelTotals['charging_kwh'], 2) }} kWh</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-2 col-6">
                                <div class="info-box bg-light">
                                    <div class="info-box-content">
                                        <span class="info-box-text">Parking</span>
                                        <span class="info-box-number">Rs. {{ number_format($fuelTotals['parking'], 2) }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-2 col-6">
                                <div class="info-box bg-light">
                                    <div class="info-box-content">
                                        <span class="info-box-text">Other</span>
                                        <span class="info-box-number">Rs. {{ number_format($fuelTotals['other'], 2) }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-2 col-6">
                                <div class="info-box bg-light">
                                    <div class="info-box-content">
                                        <span class="info-box-text">Trip Expenses</span>
                                        <span class="info-box-number">Rs. {{ number_format($moment->expenses ?? 0, 2) }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-2 col-6">
                                <div class="info-box bg-warning">
                                    <div class="info-box-content">
                                        <span class="info-box-text">Grand Total</span>
                                        <span class="info-box-number">Rs. {{ number_format($expensesTotal, 2) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        @forelse($fuelLogs as $i => $log)
                        @php $isEv = $log->fuel_type === 'ev'; @endphp
                        <div class="card card-outline card-{{ $isEv ? 'success' : 'warning' }} mb-3">
                            <div class="card-header bg-{{ $isEv ? 'success' : 'warning' }} text-white">
                                <h3 class="card-title">
                                    <i class="fas {{ $isEv ? 'fa-bolt' : 'fa-gas-pump' }}"></i>
                                    Entry #{{ $i + 1 }}
                                    <span class="badge badge-light ml-2">{{ strtoupper($log->fuel_type) }}</span>
                                </h3>
                                <div class="card-tools text-white">
                                    <i class="far fa-clock"></i> {{ $fmt($log->logged_at) }}
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    @if(!$isEv)
                                    <div class="col-md-6">
                                        <h6 class="text-warning border-bottom pb-2"><i class="fas fa-gas-pump"></i> Fuel Details</h6>
                                        <table class="table table-sm">
                                            <tr>
                                                <th width="170">Litres:</th>
                                                <td>{{ $num($log->litres) }} L</td>
                                            </tr>
                                            <tr>
                                                <th>Rate / Litre:</th>
                                                <td>Rs. {{ $num($log->rate_per_litre) }}</td>
                                            </tr>
                                            <tr>
                                                <th>Odometer (Before &rarr; After):</th>
                                                <td>
                                                    {{ $num($log->odometer_before, 1) }} &rarr; {{ $num($log->odometer_after, 1) }}
                                                    @if($log->odometer_before !== null && $log->odometer_after !== null)
                                                    <span class="badge badge-info">{{ number_format($log->odometer_after - $log->odometer_before, 1) }} km</span>
                                                    @endif
                                                </td>
                                            </tr>
                                            <tr>
                                                <th>Pump Meter (Before &rarr; After):</th>
                                                <td>
                                                    {{ $num($log->pump_meter_before) }} &rarr; {{ $num($log->pump_meter_after) }}
                                                    @if($log->pump_meter_before !== null && $log->pump_meter_after !== null)
                                                    <span class="badge badge-info">{{ number_format($log->pump_meter_after - $log->pump_meter_before, 2) }} L</span>
                                                    @endif
                                                </td>
                                            </tr>
                                            <tr class="bg-light">
                                                <th>Fuel Amount:</th>
                                                <td class="font-weight-bold">Rs. {{ $num($log->fuel_amount) }}</td>
                                            </tr>
                                        </table>
                                    </div>
                                    @else
                                    <div class="col-md-6">
                                        <h6 class="text-success border-bottom pb-2"><i class="fas fa-bolt"></i> EV Charging Details</h6>
                                        <table class="table table-sm">
                                            <tr>
                                                <th width="170">Station:</th>
                                                <td>{{ $log->charging_station ?? 'N/A' }}</td>
                                            </tr>
                                            <tr>
                                                <th>Energy:</th>
                                                <td>{{ $num($log->charging_kwh) }} kWh</td>
                                            </tr>
                                            <tr class="bg-light">
                                                <th>Charging Amount:</th>
                                                <td class="font-weight-bold">Rs. {{ $num($log->charging_amount) }}</td>
                                            </tr>
                                        </table>
                                    </div>
                                    @endif

                                    <div class="col-md-6">
                                        <h6 class="text-secondary border-bottom pb-2"><i class="fas fa-receipt"></i> Additional</h6>
                                        <table class="table table-sm">
                                            <tr>
                                                <th width="170">Parking:</th>
                                                <td>Rs. {{ $num($log->parking_amount) }}</td>
                                            </tr>
                                            <tr>
                                                <th>Other Amount:</th>
                                                <td>Rs. {{ $num($log->other_amount) }}</td>
                                            </tr>
                                            <tr>
                                                <th>Other Remarks:</th>
                                                <td>{{ $log->other_remarks ?? 'N/A' }}</td>
                                            </tr>
                                            <tr>
                                                <th>Remarks:</th>
                                                <td>{!! nl2br(e($log->remarks ?? 'N/A')) !!}</td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>

                                @php
                                $logImages = [];
                                foreach ($fuelImageLabels as $col => $label) {
                                if (!empty($log->$col)) {
                                $logImages[] = ['label' => $label, 'path' => $log->$col];
                                }
                                }
                                @endphp

                                <h6 class="border-bottom pb-2 mt-2"><i class="fas fa-images"></i> Photos</h6>
                                @if(count($logImages))
                                <div class="row">
                                    @foreach($logImages as $img)
                                    <div class="col-6 col-md-3 mb-3 text-center">
                                        <a href="{{ asset($img['path']) }}" target="_blank">
                                            <img src="{{ asset($img['path']) }}" alt="{{ $img['label'] }}" class="img-thumbnail w-100" style="height:150px;object-fit:cover;">
                                        </a>
                                        <small class="d-block mt-1 text-muted">{{ $img['label'] }}</small>
                                    </div>
                                    @endforeach
                                </div>
                                @else
                                <p class="text-muted mb-0">No photos uploaded for this entry.</p>
                                @endif
                            </div>
                        </div>
                        @empty
                        <div class="alert alert-info mt-3">
                            <i class="fas fa-info-circle"></i> No fuel or charging entries were recorded for this movement.
                        </div>
                        @endforelse
                    </div>

                    <!-- ================= CREW & GUESTS TAB ================= -->
                    <div class="tab-pane fade" id="crewguests" role="tabpanel">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="card card-outline card-primary">
                                    <div class="card-header bg-primary text-white">
                                        <h3 class="card-title"><i class="fas fa-user-tag"></i> Guides ({{ count($guides) }})</h3>
                                    </div>
                                    <div class="card-body">
                                        <ul class="list-group">
                                            @forelse($guides as $g)
                                            <li class="list-group-item"><i class="fas fa-user text-primary"></i> {{ $g->name }}</li>
                                            @empty
                                            <li class="list-group-item text-muted">No guides assigned</li>
                                            @endforelse
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card card-outline card-success">
                                    <div class="card-header bg-success text-white">
                                        <h3 class="card-title"><i class="fas fa-user-tag"></i> Ground Hostesses ({{ count($groundHostesses) }})</h3>
                                    </div>
                                    <div class="card-body">
                                        <ul class="list-group">
                                            @forelse($groundHostesses as $gh)
                                            <li class="list-group-item"><i class="fas fa-user text-success"></i> {{ $gh->name }}</li>
                                            @empty
                                            <li class="list-group-item text-muted">No ground hostesses assigned</li>
                                            @endforelse
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card card-outline card-warning mt-2">
                            <div class="card-header bg-warning text-white">
                                <h3 class="card-title"><i class="fas fa-money-check-alt"></i> Crew Attendance &amp; Allowances</h3>
                            </div>
                            <div class="card-body table-responsive p-0">
                                <table class="table table-bordered table-striped mb-0">
                                    <thead class="bg-light">
                                        <tr>
                                            <th>Name</th>
                                            <th>Role</th>
                                            <th>Status</th>
                                            <th>Allowance (Rs.)</th>
                                            <th>Remarks</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($attendance as $a)
                                        <tr>
                                            <td>{{ $a->name ?? 'N/A' }}</td>
                                            <td>{{ ucfirst($a->role ?? 'N/A') }}</td>
                                            <td><span class="badge badge-success">{{ ucfirst($a->status ?? 'N/A') }}</span></td>
                                            <td>{{ number_format($a->allowances ?? 0, 2) }}</td>
                                            <td>{{ $a->remarks ?? '' }}</td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">No attendance records</td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- ================= QUESTIONNAIRE TAB ================= -->
                    <div class="tab-pane fade" id="questionnaire" role="tabpanel">
                        <div class="card card-outline card-primary">
                            <div class="card-header bg-primary text-white">
                                <h3 class="card-title"><i class="fas fa-clipboard-check"></i> Inspection Questionnaire Answers</h3>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped">
                                        <thead class="bg-light">
                                            <tr>
                                                <th width="50">SN</th>
                                                <th>Question</th>
                                                <th>Answer</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($questionnaireAnswers as $index => $answer)
                                            @php
                                            $raw = $answer->answer;
                                            $decoded = json_decode($raw, true);
                                            $lower = strtolower(trim((string) $raw));
                                            @endphp
                                            <tr>
                                                <td>{{ $index + 1 }}</td>
                                                <td>{{ $answer->question ?? 'N/A' }}</td>
                                                <td>
                                                    @if(is_array($decoded))
                                                    @foreach($decoded as $item)
                                                    <span class="badge badge-info p-2 mr-1">{{ is_array($item) ? json_encode($item) : $item }}</span>
                                                    @endforeach
                                                    @elseif($lower === 'yes')
                                                    <span class="badge badge-success p-2"><i class="fas fa-check"></i> Yes</span>
                                                    @elseif($lower === 'no')
                                                    <span class="badge badge-danger p-2"><i class="fas fa-times"></i> No</span>
                                                    @elseif($lower === 'na')
                                                    <span class="badge badge-secondary p-2">N/A</span>
                                                    @else
                                                    {!! nl2br(e($raw)) !!}
                                                    @endif
                                                </td>
                                            </tr>
                                            @empty
                                            <tr>
                                                <td colspan="3" class="text-center text-muted">No questionnaire answers recorded</td>
                                            </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ================= INCIDENT TAB ================= -->
                    <div class="tab-pane fade" id="incident" role="tabpanel">
                        <div class="card card-outline card-danger">
                            <div class="card-header bg-danger text-white">
                                <h3 class="card-title"><i class="fas fa-exclamation-triangle"></i> Incident Report</h3>
                            </div>
                            <div class="card-body">
                                @if($moment->incident_report)
                                <div class="callout callout-danger">
                                    <h5><i class="fas fa-exclamation-circle"></i> Incident Details:</h5>
                                    <p>{!! nl2br(e($moment->incident_report)) !!}</p>
                                </div>
                                @else
                                <div class="alert alert-success mb-0">
                                    <i class="fas fa-check-circle"></i> No incidents reported for this journey.
                                </div>
                                @endif
                            </div>
                            @if($moment->incident_image)
                            <div class="card-body text-center pt-0">
                                <a href="{{ asset($moment->incident_image) }}" target="_blank">
                                    <img src="{{ asset($moment->incident_image) }}" alt="Incident Image" class="img-fluid img-thumbnail" style="max-height:400px;">
                                </a>
                                <p class="mt-2 no-print">
                                    <a href="{{ asset($moment->incident_image) }}" download class="btn btn-sm btn-primary">
                                        <i class="fas fa-download"></i> Download
                                    </a>
                                </p>
                            </div>
                            @endif
                        </div>
                    </div>

                    <!-- ================= ALL IMAGES TAB ================= -->
                    <div class="tab-pane fade" id="images" role="tabpanel">
                        @php $grouped = collect($gallery)->groupBy('group'); @endphp

                        @forelse($grouped as $group => $items)
                        <div class="card card-outline card-info mb-3">
                            <div class="card-header bg-info text-white">
                                <h3 class="card-title"><i class="fas fa-camera"></i> {{ $group }}</h3>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    @foreach($items as $img)
                                    <div class="col-6 col-md-3 mb-3 text-center">
                                        <a href="{{ asset($img['path']) }}" target="_blank">
                                            <img src="{{ asset($img['path']) }}" alt="{{ $img['label'] }}" class="img-thumbnail w-100" style="height:170px;object-fit:cover;">
                                        </a>
                                        <small class="d-block mt-1 text-muted">{{ $img['label'] }}</small>
                                        <a href="{{ asset($img['path']) }}" download class="btn btn-xs btn-outline-primary mt-1 no-print">
                                            <i class="fas fa-download"></i> Download
                                        </a>
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        @empty
                        <div class="bg-light p-5 rounded text-center">
                            <i class="fas fa-camera fa-5x text-muted"></i>
                            <p class="mt-3">No images were uploaded for this movement.</p>
                        </div>
                        @endforelse
                    </div>

                </div>
            </div>
        </div>

    </div>
</section>

@endsection

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap4.min.css">
<style>
    .small-box {
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }

    .card-header {
        border-radius: 8px 8px 0 0 !important;
    }

    .callout {
        border-radius: 5px;
        padding: 15px;
    }

    .callout-danger {
        background-color: #fff5f5;
        border-left: 5px solid #dc3545;
    }

    .nav-tabs .nav-link {
        font-weight: 500;
        padding: 10px 16px;
    }

    .nav-tabs .nav-link.active {
        border-bottom: 3px solid #007bff;
    }

    .table th {
        font-weight: 600;
        color: #495057;
    }

    .border-bottom {
        border-bottom: 2px solid #dee2e6 !important;
        margin-bottom: 15px;
        padding-bottom: 10px;
    }

    .badge {
        font-size: 90%;
    }

    .bg-teal {
        background-color: #20c997 !important;
        color: #fff !important;
    }

    .bg-orange {
        background-color: #fd7e14 !important;
        color: #fff !important;
    }

    @media print {

        .no-print,
        .nav-tabs,
        .main-header,
        .main-sidebar,
        .main-footer,
        .content-header .breadcrumb {
            display: none !important;
        }

        .content-wrapper {
            margin-left: 0 !important;
        }

        .tab-content>.tab-pane {
            display: block !important;
            opacity: 1 !important;
            page-break-inside: avoid;
        }

        .card {
            box-shadow: none !important;
            page-break-inside: avoid;
        }

        .small-box .icon {
            display: none;
        }
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap4.min.js"></script>
<script>
    $(document).ready(function() {
        // Initialize tooltips
        $('[data-toggle="tooltip"]').tooltip();

        // Handle tab click to store active tab
        $('a[data-toggle="pill"]').on('shown.bs.tab', function(e) {
            localStorage.setItem('activeMomentTab', $(e.target).attr('href'));
        });

        // Check localStorage for active tab
        var activeTab = localStorage.getItem('activeMomentTab');
        if (activeTab) {
            $('.nav-tabs a[href="' + activeTab + '"]').tab('show');
        }

        // Image zoom on click
        $('.img-thumbnail').on('click', function() {
            window.open($(this).attr('src'), '_blank');
        });
    });
</script>
@endpush