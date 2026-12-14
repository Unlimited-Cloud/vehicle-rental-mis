@extends('layouts.admin_theme.container')

@section('dynamicdata')

<div class="content-header">
    <div class="container-fluid">
        <h1>{{ isset($groundHostess) ? 'Edit Ground Hostess' : 'Add Ground Hostess' }}</h1>
    </div>
</div>

<section class="content">
<div class="container-fluid">

<div class="card card-primary card-outline">

<form action="{{ isset($groundHostess) ? route('admin.c-ground-hostesses.update',$groundHostess->id) : route('admin.c-ground-hostesses.store') }}"
      method="POST"
      enctype="multipart/form-data">

@csrf

@if(isset($groundHostess))
    @method('PUT')
@endif

<div class="card-body">

@include('layouts.admin_theme.alert')

<div class="row">

<div class="col-md-6">
<div class="form-group">
<label>Name *</label>

<input type="text"
       name="name"
       class="form-control"
       value="{{ old('name',$groundHostess->name ?? '') }}"
       required>
</div>
</div>

<div class="col-md-6">
<div class="form-group">
<label>Phone</label>

<input type="text"
       name="phone"
       class="form-control"
       value="{{ old('phone',$groundHostess->phone ?? '') }}">
</div>
</div>

<div class="col-md-6">
<div class="form-group">
<label>Email</label>

<input type="email"
       name="email"
       class="form-control"
       value="{{ old('email',$groundHostess->email ?? '') }}">
</div>
</div>

<div class="col-md-6">
<div class="form-group">
<label>Gender</label>

<select name="gender" class="form-control">
    <option value="">Select Gender</option>

    <option value="male"
        {{ old('gender', $groundHostess->gender ?? '') == 'male' ? 'selected' : '' }}>
        Male
    </option>

    <option value="female"
        {{ old('gender', $groundHostess->gender ?? '') == 'female' ? 'selected' : '' }}>
        Female
    </option>

    <option value="other"
        {{ old('gender', $groundHostess->gender ?? '') == 'other' ? 'selected' : '' }}>
        Other
    </option>
</select>
</div>
</div>

<div class="col-md-12">
<div class="form-group">
<label>Address</label>

<textarea name="address"
          class="form-control"
          rows="3">{{ old('address',$groundHostess->address ?? '') }}</textarea>
</div>
</div>

<div class="col-md-6">
<div class="form-group">
<label>Status</label>

<select name="status" class="form-control">

    <option value="1"
        {{ old('status',$groundHostess->status ?? 1) == 1 ? 'selected' : '' }}>
        Active
    </option>

    <option value="0"
        {{ old('status',$groundHostess->status ?? 1) == 0 ? 'selected' : '' }}>
        Inactive
    </option>

</select>
</div>
</div>

<div class="col-md-12">
<div class="form-group">
<label>Remarks</label>

<textarea name="remarks"
          class="form-control"
          rows="3">{{ old('remarks',$groundHostess->remarks ?? '') }}</textarea>
</div>
</div>

</div>
</div>

<div class="card-footer text-right">
<button type="submit" class="btn btn-primary">

{{ isset($groundHostess) ? 'Update Ground Hostess' : 'Add Ground Hostess' }}

</button>
</div>

</form>

</div>
</div>
</section>

@endsection