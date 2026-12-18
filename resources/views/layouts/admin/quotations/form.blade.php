@extends('layouts.admin_theme.container')

@section('dynamicdata')
@php $q = $quotation ?? null; @endphp
<div class="content-header">
    <div class="container-fluid d-flex justify-content-between align-items-center">
        <h1>{{ $q ? 'Edit Quotation ' . $q->quotation_no : 'New Quotation' }}</h1>
        <a href="{{ route('admin.quotations.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left mr-1"></i> Back
        </a>
    </div>
</div>

<section class="content">
<div class="container-fluid">
@include('layouts.admin_theme.alert')
@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="card card-primary card-outline">
<form method="POST" action="{{ $q ? route('admin.quotations.update', $q->id) : route('admin.quotations.store') }}">
    @csrf
    @if($q) @method('PUT') @endif

    <div class="card-body">
        <div class="row">
            <div class="col-md-4 form-group">
                <label>Customer <span class="text-danger">*</span></label>
                <select name="customer_id" class="form-control" required>
                    <option value="">Select Customer</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}" {{ old('customer_id', $q->customer_id ?? '') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 form-group">
                <label>Passenger</label>
                <input type="text" name="passenger" class="form-control" value="{{ old('passenger', $q->passenger ?? '') }}">
            </div>
            <div class="col-md-4 form-group">
                <label>File No</label>
                <input type="text" name="file_no" class="form-control" value="{{ old('file_no', $q->file_no ?? '') }}">
            </div>

            <div class="col-md-4 form-group">
                <label>Vehicle <small class="text-muted">(required before confirming)</small></label>
                <select name="vehicle_id" class="form-control">
                    <option value="">Select Vehicle</option>
                    @foreach($vehicles as $v)
                        <option value="{{ $v->id }}" {{ old('vehicle_id', $q->vehicle_id ?? '') == $v->id ? 'selected' : '' }}>{{ $v->vehicle_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 form-group">
                <label>Driver</label>
                <select name="driver_id" class="form-control">
                    <option value="">Select Driver</option>
                    @foreach($drivers as $d)
                        <option value="{{ $d->id }}" {{ old('driver_id', $q->driver_id ?? '') == $d->id ? 'selected' : '' }}>{{ $d->user->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 form-group">
                <label>Helper</label>
                <select name="helper_id" class="form-control">
                    <option value="">Select Helper</option>
                    @foreach($helpers as $h)
                        <option value="{{ $h->id }}" {{ old('helper_id', $q->helper_id ?? '') == $h->id ? 'selected' : '' }}>{{ $h->user->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4 form-group">
                <label>Pickup Destination</label>
                <input type="text" name="from_destination" class="form-control" value="{{ old('from_destination', $q->from_destination ?? '') }}">
            </div>
            <div class="col-md-4 form-group">
                <label>Dropout Destination</label>
                <input type="text" name="to_destination" class="form-control" value="{{ old('to_destination', $q->to_destination ?? '') }}">
            </div>
            <div class="col-md-4 form-group">
                <label>No. of People</label>
                <input type="number" min="1" name="no_of_people" class="form-control" value="{{ old('no_of_people', $q->no_of_people ?? '') }}">
            </div>

            <div class="col-md-3 form-group">
                <label>Start Date <span class="text-danger">*</span></label>
                <input type="date" id="start_date" name="start_date" class="form-control" required
                       value="{{ old('start_date', optional($q->start_date ?? null)->format('Y-m-d') ?? now()->format('Y-m-d')) }}">
            </div>
            <div class="col-md-3 form-group">
                <label>Start Time <span class="text-danger">*</span></label>
                <input type="time" name="start_time" class="form-control" required
                       value="{{ old('start_time', isset($q) ? substr($q->start_time, 0, 5) : '') }}">
            </div>
            <div class="col-md-3 form-group">
                <label>End Date <span class="text-danger">*</span></label>
                <input type="date" id="end_date" name="end_date" class="form-control" required
                       value="{{ old('end_date', optional($q->end_date ?? null)->format('Y-m-d') ?? now()->format('Y-m-d')) }}">
            </div>
            <div class="col-md-3 form-group">
                <label>End Time</label>
                <input type="time" name="end_time" class="form-control"
                       value="{{ old('end_time', isset($q) && $q->end_time ? substr($q->end_time, 0, 5) : '') }}">
            </div>

            <div class="col-md-4 form-group">
                <label>Status</label>
                <select name="status" class="form-control">
                    @foreach(['draft' => 'Draft', 'sent' => 'Sent to customer', 'rejected' => 'Rejected'] as $val => $label)
                        <option value="{{ $val }}" {{ old('status', $q->status ?? 'draft') == $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            
        </div>
        <div class="form-group">
            <label>Routes</label>
            <textarea name="notes" rows="2" class="form-control">{{ old('notes', $q->notes ?? '') }}</textarea>
        </div>

        <hr>
        <h4 class="mb-3">Pricing</h4>
        <div class="row">
            <div class="col-md-3 form-group">
                <label>Amount</label>
                <input type="number" step="0.01" min="0" id="amount" name="amount" class="form-control" value="{{ old('amount', $q->amount ?? 0) }}">
            </div>
            <div class="col-md-3 form-group">
                <label>Discount Type</label>
                <select id="discount_type" name="discount_type" class="form-control">
                    <option value="amount" {{ old('discount_type', $q->discount_type ?? 'amount') == 'amount' ? 'selected' : '' }}>Fixed Amount</option>
                    <option value="percentage" {{ old('discount_type', $q->discount_type ?? '') == 'percentage' ? 'selected' : '' }}>Percentage</option>
                </select>
            </div>
            <div class="col-md-3 form-group">
                <label>Discount</label>
                <input type="number" step="0.01" min="0" id="discount" name="discount" class="form-control" value="{{ old('discount', $q->discount ?? 0) }}">
            </div>
            <div class="col-md-3 form-group">
                <label>Apply VAT (13%)</label>
                <select id="vat" name="vat" class="form-control">
                    <option value="0" {{ old('vat', ($q->vat ?? false) ? '1' : '0') == '0' ? 'selected' : '' }}>No</option>
                    <option value="1" {{ old('vat', ($q->vat ?? false) ? '1' : '0') == '1' ? 'selected' : '' }}>Yes</option>
                </select>
            </div>
            <div class="col-md-3 form-group">
                <label>VAT Amount</label>
                <input type="text" id="vat_amount" class="form-control" readonly>
            </div>
            <div class="col-md-3 form-group">
                <label>Total Amount</label>
                <input type="text" id="total_amount" class="form-control" readonly>
            </div>
        </div>

        <hr>
        <h4 class="mb-3">Payment (optional)</h4>
        <div class="row">
            <div class="col-md-3 form-group">
                <label>Paid Amount</label>
                <input type="number" step="0.01" min="0" id="paid_amount" name="paid_amount" class="form-control" value="{{ old('paid_amount', $q->paid_amount ?? 0) }}">
            </div>
            <div class="col-md-3 form-group">
                <label>Remaining Balance</label>
                <input type="text" id="remaining_balance" class="form-control" readonly>
            </div>
            <div class="col-md-3 form-group">
                <label>Payment Method</label>
                <select name="payment_method" class="form-control">
                    <option value="">Select Payment Method</option>
                    @foreach(['cash' => 'Cash', 'bank_transfer' => 'Bank Transfer', 'card' => 'Card', 'online' => 'Online', 'cheque' => 'Cheque'] as $val => $label)
                        <option value="{{ $val }}" {{ old('payment_method', $q->payment_method ?? '') == $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 form-group">
                <label>Payment Status</label>
                <select name="payment_status" class="form-control">
                    @foreach(['0' => 'Pending', '1' => 'Paid', '2' => 'Partial'] as $val => $label)
                        <option value="{{ $val }}" {{ (string) old('payment_status', $q->payment_status ?? '0') === (string) $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 form-group">
                <label>Payment Date</label>
                <input type="date" name="payment_date" class="form-control"
                       value="{{ old('payment_date', optional($q->payment_date ?? null)->format('Y-m-d')) }}">
            </div>
            <div class="col-md-9 form-group">
                <label>Payment Notes</label>
                <textarea name="payment_note" rows="2" class="form-control">{{ old('payment_note', $q->payment_note ?? '') }}</textarea>
            </div>
        </div>

        <hr>
        <div class="form-group">
            <label>Signage Information</label>
            <textarea name="signage_information" rows="2" class="form-control">{{ old('signage_information', $q->signage_information ?? '') }}</textarea>
        </div>
        
    </div>

    <div class="card-footer">
        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> {{ $q ? 'Update Quotation' : 'Save Quotation' }}</button>
    </div>
</form>
</div>
</div>
</section>
@endsection

@section('scripts')
<script>
const VAT_RATE = 0.13;

function recalc() {
    const amount = parseFloat($('#amount').val()) || 0;
    const discount = parseFloat($('#discount').val()) || 0;
    const type = $('#discount_type').val();
    const discAmt = discount > 0 ? (type === 'percentage' ? amount * discount / 100 : discount) : 0;
    const after = Math.max(0, amount - discAmt);
    const vat = ($('#vat').val() === '1' && after > 0) ? after * VAT_RATE : 0;
    const total = after + vat;
    const paid = parseFloat($('#paid_amount').val()) || 0;

    $('#vat_amount').val(vat.toFixed(2));
    $('#total_amount').val(total.toFixed(2));
    $('#remaining_balance').val((total - paid).toFixed(2));
}

$('#amount, #discount, #discount_type, #vat, #paid_amount').on('input change', recalc);

// same behaviour as the booking form: picking a start date sets the end date
$('#start_date').on('change', function () { $('#end_date').val($(this).val()); });

recalc();
</script>
@endsection