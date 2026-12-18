@extends('layouts.admin_theme.container')

@section('dynamicdata')
<div class="content-header">
    <div class="container-fluid d-flex justify-content-between align-items-center">
        <h1>Quotations</h1>
        <a href="{{ route('admin.quotations.create') }}" class="btn btn-primary btn-sm">
            <i class="fa fa-plus"></i> New Quotation
        </a>
    </div>
</div>

<section class="content">
<div class="container-fluid">
@include('layouts.admin_theme.alert')

{{-- ================= FILTERS ================= --}}
<div class="card card-outline card-secondary">
    <div class="card-body py-2">
        <form method="GET" action="{{ route('admin.quotations.index') }}" class="form-row align-items-end">
            <div class="col-md-2 form-group mb-2">
                <label class="mb-0"><small>Created from</small></label>
                <input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2 form-group mb-2">
                <label class="mb-0"><small>Created to</small></label>
                <input type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-3 form-group mb-2">
                <label class="mb-0"><small>Customer</small></label>
                <select name="customer_id" class="form-control form-control-sm">
                    <option value="">All customers</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}" {{ request('customer_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 form-group mb-2">
                <label class="mb-0"><small>List status</small></label>
                <select name="status" class="form-control form-control-sm">
                    <option value="">All</option>
                    @foreach(['draft', 'sent', 'rejected', 'converted'] as $s)
                        <option value="{{ $s }}" {{ request('status') == $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 form-group mb-2">
                <button class="btn btn-info btn-sm"><i class="fa fa-filter"></i> Apply</button>
                <a href="{{ route('admin.quotations.index') }}" class="btn btn-secondary btn-sm"><i class="fa fa-refresh"></i> Reset</a>
            </div>
        </form>
    </div>
</div>

{{-- ================= SUMMARY CARDS ================= --}}
<div class="row">
    <div class="col-md-3 col-6">
        <div class="small-box bg-primary">
            <div class="inner">
                <h3>{{ $stats['total'] }}</h3>
                <p>Total Quotations<br><small>रू {{ number_format($stats['total_value'], 2) }}</small></p>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="small-box bg-success">
            <div class="inner">
                <h3>{{ $stats['by_status']['converted']['count'] }}</h3>
                <p>Converted to Booking<br><small>रू {{ number_format($stats['by_status']['converted']['value'], 2) }}</small></p>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="small-box bg-danger">
            <div class="inner">
                <h3>{{ $stats['by_status']['rejected']['count'] }}</h3>
                <p>Rejected<br><small>रू {{ number_format($stats['by_status']['rejected']['value'], 2) }}</small></p>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="small-box bg-warning">
            <div class="inner">
                <h3>{{ $stats['open'] }}</h3>
                <p>Still Open (draft + sent)<br><small>रू {{ number_format($stats['open_value'], 2) }}</small></p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    {{-- ================= STATUS BREAKDOWN ================= --}}
    <div class="col-md-5">
        <div class="card card-outline card-primary">
            <div class="card-header"><h3 class="card-title">Status Breakdown</h3></div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr><th>Status</th><th class="text-right">Count</th><th class="text-right">% of total</th><th class="text-right">Value (रू)</th></tr>
                    </thead>
                    <tbody>
                    @foreach(['draft' => 'secondary', 'sent' => 'info', 'rejected' => 'danger', 'converted' => 'success'] as $s => $color)
                        @php $row = $stats['by_status'][$s]; @endphp
                        <tr>
                            <td><span class="badge badge-{{ $color }}">{{ ucfirst($s) }}</span></td>
                            <td class="text-right">{{ $row['count'] }}</td>
                            <td class="text-right">{{ $stats['total'] ? round($row['count'] / $stats['total'] * 100, 1) : 0 }}%</td>
                            <td class="text-right">{{ number_format($row['value'], 2) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="table-active">
                            <td><strong>Total</strong></td>
                            <td class="text-right"><strong>{{ $stats['total'] }}</strong></td>
                            <td class="text-right">100%</td>
                            <td class="text-right"><strong>{{ number_format($stats['total_value'], 2) }}</strong></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div class="card-footer">
                <div><strong>Conversion rate:</strong> {{ $stats['conversion_rate'] }}% <small class="text-muted">(converted ÷ all quotations)</small></div>
                <div><strong>Win rate:</strong> {{ $stats['decided_rate'] }}% <small class="text-muted">(converted ÷ converted + rejected)</small></div>
                <div><strong>Avg. time to convert:</strong>
                    {{ $stats['avg_days_convert'] !== null ? $stats['avg_days_convert'] . ' days' : '-' }}
                </div>
            </div>
        </div>
    </div>

    {{-- ================= MONTHLY ================= --}}
    <div class="col-md-7">
        <div class="card card-outline card-primary">
            <div class="card-header"><h3 class="card-title">By Month (created date)</h3></div>
            <div class="card-body p-0 table-responsive" style="max-height:280px; overflow-y:auto;">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr>
                            <th>Month</th><th class="text-right">Total</th>
                            <th class="text-right">Draft</th><th class="text-right">Sent</th>
                            <th class="text-right">Rejected</th><th class="text-right">Converted</th>
                            <th class="text-right">Quoted (रू)</th><th class="text-right">Won (रू)</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($monthly as $month => $m)
                        <tr>
                            <td>{{ \Carbon\Carbon::createFromFormat('Y-m', $month)->format('M Y') }}</td>
                            <td class="text-right">{{ $m['total'] }}</td>
                            <td class="text-right">{{ $m['draft'] }}</td>
                            <td class="text-right">{{ $m['sent'] }}</td>
                            <td class="text-right text-danger">{{ $m['rejected'] }}</td>
                            <td class="text-right text-success">{{ $m['converted'] }}</td>
                            <td class="text-right">{{ number_format($m['value'], 2) }}</td>
                            <td class="text-right">{{ number_format($m['won_value'], 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted">No quotations in this range</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- ================= LIST ================= --}}
<div class="card card-primary card-outline">
<div class="card-body">
<div class="table-responsive">
<table id="dataTable" class="table table-bordered table-striped">
    <thead>
        <tr>
            <th>Quotation No</th>
            <th>Created</th>
            <th>Start Date</th>
            <th>Customer</th>
            <th>Passenger</th>
            <th>File No</th>
            <th>Vehicle</th>
            <th>Total</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
    @foreach($quotations as $q)
        @php $colors = ['draft' => 'secondary', 'sent' => 'info', 'rejected' => 'danger', 'converted' => 'success']; @endphp
        <tr>
            <td>{{ $q->quotation_no }}</td>
            <td data-order="{{ $q->created_at->format('Y-m-d') }}">{{ $q->created_at->format('M d, Y') }}</td>
            <td data-order="{{ $q->start_date->format('Y-m-d') }}">{{ $q->start_date->format('M d, Y') }} {{ substr($q->start_time, 0, 5) }}</td>
            <td>{{ $q->customer->name ?? '-' }}</td>
            <td>{{ $q->passenger ?: '-' }}</td>
            <td>{{ $q->file_no ?: '-' }}</td>
            <td>{{ $q->vehicle->vehicle_name ?? '-' }}</td>
            <td class="text-right" data-order="{{ $q->total_amount }}">{{ number_format($q->total_amount, 2) }}</td>
            <td>
                <span class="badge badge-{{ $colors[$q->status] ?? 'secondary' }}">{{ ucfirst($q->status) }}</span>
                @if($q->converted_at)
                    <br><small class="text-muted">{{ $q->converted_at->format('M d, Y') }}</small>
                @endif
            </td>
            <td>
                @if($q->isConverted())
                    <a href="{{ route('admin.vehicle_bookings.show', $q->converted_booking_id) }}" class="btn btn-sm btn-outline-success">
                        <i class="fas fa-eye"></i> View Booking
                    </a>
                @else
                    <a href="{{ route('admin.quotations.edit', $q->id) }}" class="btn btn-sm btn-primary"><i class="fas fa-edit"></i></a>

                    <form method="POST" action="{{ route('admin.quotations.convert', $q->id) }}" class="d-inline"
                          onsubmit="return confirm('Convert this quotation into a CONFIRMED booking?');">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-check"></i> Confirm as Booking</button>
                    </form>

                    <form method="POST" action="{{ route('admin.quotations.destroy', $q->id) }}" class="d-inline"
                          onsubmit="return confirm('Delete this quotation?');">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                    </form>
                @endif
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>
</div>
</div>

</div>
</section>
@endsection