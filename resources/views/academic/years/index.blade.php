@extends('master.master')
@section('title', 'College Years')
@section('page_title', 'Academic Structure')
@section('content')
<ul class="nav nav-pills pdc-tabs mb-3">
    @can('session_view')
      <li class="nav-item"><a class="nav-link" href="{{ route('academic.sessions.index') }}"><i class="bi bi-calendar-check me-1"></i> College Sessions</a></li>
    @endcan
    @can('year_view')
      <li class="nav-item"><a class="nav-link active" href="{{ route('academic.years.index') }}"><i class="bi bi-calendar3 me-1"></i> College Years</a></li>
    @endcan
    @can('class_view')
      <li class="nav-item"><a class="nav-link" href="{{ route('academic.classes.index') }}"><i class="bi bi-collection me-1"></i> Classes</a></li>
    @endcan
</ul>

<div class="card table-card" data-ajax-table data-url="{{ route('academic.years.index') }}" data-search-input="#yearSearch">
  <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
    <span>All College Years</span>
    <div class="d-flex align-items-center gap-2">
      <input type="text" class="form-control form-control-sm" id="yearSearch" style="width:220px" placeholder="Search years..." value="{{ request('search') }}">
      @can('year_add')
        <button type="button" class="btn btn-brand btn-sm" data-bs-toggle="modal" data-bs-target="#yearModal" onclick="prepareAddModal('yearModal', '{{ route('academic.years.store') }}')">
          <i class="bi bi-plus-lg me-1"></i> Add Year
        </button>
      @endcan
    </div>
  </div>
  <div data-table-target>@include('academic.years.partials.table', ['years' => $years])</div>
  <div data-pagination-target>@include('components.ajax-pagination', ['paginator' => $years])</div>
</div>

@canany(['year_add', 'year_update'])
  @include('academic.years.partials.modal', ['sessions' => $sessions])
@endcanany
@endsection
