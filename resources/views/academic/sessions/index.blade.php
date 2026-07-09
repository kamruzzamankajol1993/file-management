@extends('master.master')
@section('title', 'College Sessions')
@section('page_title', 'Academic Structure')
@section('content')
<ul class="nav nav-pills pdc-tabs mb-3">
    @can('session_view')
      <li class="nav-item"><a class="nav-link active" href="{{ route('academic.sessions.index') }}"><i class="bi bi-calendar-check me-1"></i> College Sessions</a></li>
    @endcan
    @can('year_view')
      <li class="nav-item"><a class="nav-link" href="{{ route('academic.years.index') }}"><i class="bi bi-calendar3 me-1"></i> College Years</a></li>
    @endcan
    @can('class_view')
      <li class="nav-item"><a class="nav-link" href="{{ route('academic.classes.index') }}"><i class="bi bi-collection me-1"></i> Classes</a></li>
    @endcan
</ul>

<div class="card table-card" data-ajax-table data-url="{{ route('academic.sessions.index') }}" data-search-input="#sessionSearch">
  <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
    <span>College Sessions</span>
    <div class="d-flex align-items-center gap-2">
      <input id="sessionSearch" type="text" class="form-control form-control-sm" style="width:220px" placeholder="Search session..." value="{{ request('search') }}">
      @can('session_add')
        <button type="button" class="btn btn-brand btn-sm" data-bs-toggle="modal" data-bs-target="#sessionModal" onclick="prepareAddModal('sessionModal', '{{ route('academic.sessions.store') }}')">
          <i class="bi bi-plus-lg me-1"></i> Add Session
        </button>
      @endcan
    </div>
  </div>
  <div data-table-target>@include('academic.sessions.partials.table', ['sessions' => $sessions])</div>
  <div data-pagination-target>@include('components.ajax-pagination', ['paginator' => $sessions])</div>
</div>

@canany(['session_add', 'session_update'])
  @include('academic.sessions.partials.modal')
@endcanany
@endsection
