@php
    $totals = $mileageReport['totals'];
    $num = fn ($v, $d = 0) => $v === null ? '-' : number_format($v, $d);
@endphp

<div class="tab-pane fade" id="mileage" role="tabpanel" aria-labelledby="mileage-tab">
    <div class="row">
        @foreach([
            ['Km moved', $num($totals['moved_km']), 'bg-info', 'fa-road'],
            ['Average km/L', $num($totals['avg_kmpl'], 2), 'bg-primary', 'fa-tachometer-alt'],
            ['Km with guests', $num($totals['guest_km']), 'bg-success', 'fa-users'],
            ['Fuel (L)', $num($totals['litres'], 2), 'bg-warning', 'fa-gas-pump'],
            ['Incomplete trips', $num($totals['incomplete']), 'bg-danger', 'fa-exclamation-triangle'],
        ] as [$label, $value, $class, $icon])
            <div class="col-md-4 col-6">
                <div class="info-box {{ $class }}">
                    <span class="info-box-icon"><i class="fas {{ $icon }}"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">{{ $label }}</span>
                        <span class="info-box-number">{{ $value }}</span>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if($mileageReport['unmatched'] > 0)
        <div class="alert alert-warning">
            {{ $mileageReport['unmatched'] }} movement(s) are not counted because their vehicle number matches no vehicle.
        </div>
    @endif

    <h5 class="mt-3">Mileage by Vehicle</h5>
    <div class="table-responsive">
        <table class="table table-sm table-bordered table-striped table-hover">
            <thead>
                <tr>
                    <th>Vehicle</th>
                    <th>Trips</th>
                    <th>Incomplete</th>
                    <th>Km moved</th>
                    <th>Mileage (km/L)</th>
                    <th>Trip km</th>
                    <th>To pickup</th>
                    <th>With guests</th>
                    <th>Return</th>
                    <th>Est. return (not in total)</th>
                    <th>Outside trips</th>
                    <th>Litres</th>
                    <th>Fuel cost</th>
                    <th>Fuel cost/km</th>
                </tr>
            </thead>
            <tbody>
                @forelse($mileageReport['rows'] as $row)
                    <tr>
                        <td><strong>{{ $row['vehicle_name'] }}</strong><br><small>{{ $row['plate'] }}</small></td>
                        <td>{{ $row['trips'] }}</td>
                        <td>{{ $row['incomplete'] }}</td>
                        <td class="text-right"><strong>{{ $num($row['moved_km']) }}</strong></td>
                        <td class="text-right">
                            <strong>{{ $num($row['kmpl'], 2) }}</strong>
                            @if($row['kmpl_basis'])<br><small>{{ $row['kmpl_basis'] }}</small>@endif
                        </td>
                        <td class="text-right">{{ $num($row['total_km']) }}</td>
                        <td class="text-right">{{ $num($row['pickup_km']) }}</td>
                        <td class="text-right">{{ $num($row['guest_km']) }}</td>
                        <td class="text-right">{{ $num($row['return_km']) }}</td>
                        <td class="text-right">{{ $num($row['est_return']) }}</td>
                        <td class="text-right">{{ $num($row['untracked_km']) }}</td>
                        <td class="text-right">{{ $num($row['litres'], 2) }}</td>
                        <td class="text-right">₹ {{ $num($row['fuel_cost'], 2) }}</td>
                        <td class="text-right">{{ $num($row['cost_per_km'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="14" class="text-center">No mileage data for this period</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h5 class="mt-4">Trip Details</h5>
    <div class="table-responsive">
        <table id="mileageTripsTable" class="table table-sm table-bordered table-striped show-search-bar">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Vehicle</th>
                    <th>Booking</th>
                    <th>Record</th>
                    <th>Start km</th>
                    <th>End km</th>
                    <th>Distance</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($mileageReport['trips'] as $trip)
                    <tr>
                        <td>{{ $trip['date'] }}</td>
                        <td>{{ $trip['vehicle_name'] }}</td>
                        <td>{{ $trip['booking_id'] ? '#' . $trip['booking_id'] : '-' }}</td>
                        <td>{{ $trip['format'] }}</td>
                        <td class="text-right">{{ $num($trip['start_km']) }}</td>
                        <td class="text-right">{{ $num($trip['end_km']) }}</td>
                        <td class="text-right">{{ $num($trip['total_km']) }}</td>
                        <td>
                            <span class="badge badge-{{ $trip['issue'] ? 'danger' : 'success' }}">
                                {{ $trip['issue'] ?? 'OK' }}
                            </span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>