@extends('layouts.admin_theme.container')

@section('dynamicdata')

<div class="content-header">
    <div class="container-fluid">
        <h1>Guides</h1>
    </div>
</div>

<section class="content">
<div class="container-fluid">

<div class="card card-primary card-outline card-tabs">

<div class="card-body">

@include('layouts.admin_theme.alert')

<div class="d-flex justify-content-between mb-3">

<a href="{{ route('admin.c-guides.create') }}"
   class="btn btn-sm btn-primary">

    <i class="fa fa-plus"></i> Add Guide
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

@foreach($guides as $g)

<tr>

<td>{{ $loop->iteration }}</td>

<td>{{ $g->name }}</td>

<td>{{ $g->phone }}</td>

<td>{{ $g->email }}</td>

<td>
<span class="badge bg-info">
    {{ ucfirst($g->gender) }}
</span>
</td>

<td>{{ $g->address }}</td>

<td>

@if($g->status)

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
<a href="{{ route('admin.c-guides.show', $g->id) }}"
   class="btn btn-primary btn-sm">

    <i class="fas fa-eye"></i>
</a>

<a href="{{ route('admin.c-guides.edit', $g->id) }}"
   class="btn btn-primary btn-sm">

    <i class="fas fa-edit"></i>
</a>

<form action="{{ route('admin.c-guides.destroy', $g->id) }}"
      method="POST"
      style="display:inline-block;"
      onsubmit="return confirm('Delete this guide?');">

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