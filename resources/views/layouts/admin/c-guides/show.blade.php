@extends('layouts.admin_theme.container')

@section('dynamicdata')

<div class="content-header">
    <div class="container-fluid">
        <h1>Guide Details</h1>
    </div>
</div>

<section class="content">
<div class="container-fluid">

<div class="row">

{{-- LEFT SIDE --}}
<div class="col-md-4">

<div class="card card-primary card-outline">

<div class="card-body box-profile text-center">

<h3 class="profile-username mt-3">
    {{ $guide->name }}
</h3>

<p class="text-muted">
    {{ ucfirst($guide->gender) }}
</p>

@if($guide->status)

<span class="badge bg-success px-3 py-2">
    Active
</span>

@else

<span class="badge bg-danger px-3 py-2">
    Inactive
</span>

@endif

</div>

</div>

{{-- CONTACT INFO --}}
<div class="card">

<div class="card-header">
    <h3 class="card-title">
        <i class="fas fa-phone"></i> Contact Information
    </h3>
</div>

<div class="card-body">

@if($guide->email)

<strong>Email</strong>

<p class="text-muted">
    {{ $guide->email }}
</p>

<hr>

@endif

@if($guide->phone)

<strong>Phone</strong>

<p class="text-muted">
    {{ $guide->phone }}
</p>

<hr>

@endif

@if($guide->address)

<strong>Address</strong>

<p class="text-muted">
    {{ $guide->address }}
</p>

@endif

</div>
</div>

</div>

{{-- RIGHT SIDE --}}
<div class="col-md-8">

{{-- BASIC DETAILS --}}
<div class="card card-primary card-outline">

<div class="card-header">
    <h3 class="card-title">
        <i class="fas fa-user"></i> Basic Information
    </h3>
</div>

<div class="card-body">

<div class="row">

<div class="col-md-6">

<strong>Gender</strong>

<p class="text-muted">
    {{ ucfirst($guide->gender) }}
</p>

</div>

@if($guide->created_at)

<div class="col-md-6">

<strong>Joined Date</strong>

<p class="text-muted">
    {{ $guide->created_at->format('d M Y') }}
</p>

</div>

@endif

</div>

</div>

</div>

{{-- REMARKS --}}
@if($guide->remarks)

<div class="card card-secondary card-outline">

<div class="card-header">
    <h3 class="card-title">
        <i class="fas fa-sticky-note"></i> Remarks
    </h3>
</div>

<div class="card-body">

<p class="text-muted mb-0">
    {{ $guide->remarks }}
</p>

</div>

</div>

@endif

</div>

</div>

</div>
</section>

@endsection