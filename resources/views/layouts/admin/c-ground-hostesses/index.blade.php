@extends('layouts.admin_theme.container')

@section('dynamicdata')

<div class="content-header">
    <div class="container-fluid">
        <h1>Ground Hostesses</h1>
    </div>
</div>

<section class="content">
<div class="container-fluid">

<div class="card card-primary card-outline card-tabs">

<div class="card-body">

@include('layouts.admin_theme.alert')

<div class="d-flex justify-content-between mb-3">

<a href="{{ route('admin.c-ground-hostesses.create') }}"
   class="btn btn-sm btn-primary">

    <i class="fa fa-plus"></i> Add Ground Hostess
</a>

</div>

<div class="table-responsive">

<table id="dataTable"
       class="table table-bordered table-striped show-search-bar">

<thead>
<tr>

<th>SN</th>
<th>Name</th>
<th>Phone</th>
<th>Email</th>
<th>Gender</th>
<th>Address</th>
<th>Status</th>
<th>Actions</th>

</tr>
</thead>

<tbody>

@foreach($groundHostesses as $gh)

<tr>

<td>{{ $loop->iteration }}</td>

<td>{{ $gh->name }}</td>

<td>{{ $gh->phone }}</td>

<td>{{ $gh->email }}</td>

<td>
<span class="badge bg-info">
    {{ ucfirst($gh->gender) }}
</span>
</td>

<td>{{ $gh->address }}</td>

<td>

@if($gh->status)

<span class="badge bg-success">
    Active
</span>

@else

<span class="badge bg-danger">
    Inactive
</span>

@endif

</td>

<td>
<a href="{{ route('admin.c-ground-hostesses.show', $gh->id) }}"
   class="btn btn-primary btn-sm">

    <i class="fas fa-eye"></i>
</a>

<a href="{{ route('admin.c-ground-hostesses.edit', $gh->id) }}"
   class="btn btn-primary btn-sm">

    <i class="fas fa-edit"></i>
</a>

<form action="{{ route('admin.c-ground-hostesses.destroy', $gh->id) }}"
      method="POST"
      style="display:inline-block;"
      onsubmit="return confirm('Delete this ground hostess?');">

    @csrf
    @method('DELETE')

    <button type="submit"
            class="btn btn-sm bg-red">

        <i class="fa fa-trash"></i>
    </button>

</form>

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

@push('scripts')

<script>
$(document).ready(function() {
    $('#dataTable').DataTable();
});
</script>

@endpush