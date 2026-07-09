@extends('master.master')
@section('title', 'Classes')
@section('page_title', 'Academic Structure')
@section('content')
<ul class="nav nav-pills pdc-tabs mb-3">
    @can('session_view')
      <li class="nav-item"><a class="nav-link" href="{{ route('academic.sessions.index') }}"><i class="bi bi-calendar-check me-1"></i> College Sessions</a></li>
    @endcan
    @can('year_view')
      <li class="nav-item"><a class="nav-link" href="{{ route('academic.years.index') }}"><i class="bi bi-calendar3 me-1"></i> College Years</a></li>
    @endcan
    @can('class_view')
      <li class="nav-item"><a class="nav-link active" href="{{ route('academic.classes.index') }}"><i class="bi bi-collection me-1"></i> Classes</a></li>
    @endcan
</ul>

<div class="card table-card" data-ajax-table data-url="{{ route('academic.classes.index') }}" data-search-input="#classSearch" data-filter-inputs="#classYearFilter">
  <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
    <span>Year Wise Class List</span>
    <div class="d-flex align-items-center gap-2 flex-wrap">
      <select class="form-select form-select-sm" id="classYearFilter" name="college_year_id" style="width:180px" data-choices data-placeholder="All Years">
        <option value="">All Years</option>
        @foreach($years as $year)
          <option value="{{ $year->id }}" @selected((string) request('college_year_id') === (string) $year->id)>{{ $year->name }}</option>
        @endforeach
      </select>
      <input type="text" class="form-control form-control-sm" id="classSearch" style="width:200px" placeholder="Search classes..." value="{{ request('search') }}">
      @can('class_add')
        <button type="button" class="btn btn-brand btn-sm" data-bs-toggle="modal" data-bs-target="#classModal" onclick="prepareAddModal('classModal', '{{ route('academic.classes.store') }}')">
          <i class="bi bi-plus-lg me-1"></i> Add Class
        </button>
      @endcan
    </div>
  </div>
  <div data-table-target>@include('academic.classes.partials.table', ['classes' => $classes])</div>
  <div data-pagination-target>@include('components.ajax-pagination', ['paginator' => $classes])</div>
</div>

@canany(['class_add', 'class_update'])
  @include('academic.classes.partials.modal', ['years' => $years])
@endcanany
@endsection
