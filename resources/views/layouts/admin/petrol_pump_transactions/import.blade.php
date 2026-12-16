@extends('layouts.admin_theme.container')

@section('dynamicdata')
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1>Petrol Pump Transactions</h1>
            </div>
        </div>
    </div>
</div>
@if($errors->any())
    <div class="alert alert-danger">{!! implode('<br>', array_map('e', $errors->all())) !!}</div>
@endif
@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<form method="POST" action="{{ route('admin.petrol-pump-transactions.import') }}" enctype="multipart/form-data">
    @csrf
    <input type="file" name="file" accept=".xlsx,.xls,.csv" required>
    <button type="submit" class="btn btn-primary btn-sm">Import</button>
</form>


@endsection