@extends('master.master')
@section('title', 'Designations')
@section('page_title', 'User Management')
@section('content')
<ul class="nav nav-pills pdc-tabs mb-3">
    @can('teacher_view')
      <li class="nav-item"><a class="nav-link" href="{{ route('users.teachers.index') }}"><i class="bi bi-person-badge me-1"></i> Teachers</a></li>
    @endcan
    @can('designation_view')
      <li class="nav-item"><a class="nav-link active" href="{{ route('users.designations.index') }}"><i class="bi bi-person-lines-fill me-1"></i> Designations</a></li>
    @endcan
</ul>

<div class="card table-card" data-ajax-table data-url="{{ route('users.designations.index') }}" data-search-input="#designationSearch">
  <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
    <span>Designations</span>
    <div class="d-flex align-items-center gap-2">
      <input type="text" class="form-control form-control-sm" id="designationSearch" style="width:220px" placeholder="Search designation..." value="{{ request('search') }}">
      @can('designation_add')
        <button type="button" class="btn btn-brand btn-sm" data-bs-toggle="modal" data-bs-target="#designationModal" onclick="prepareAddModal('designationModal', '{{ route('users.designations.store') }}')"><i class="bi bi-plus-lg me-1"></i> Add Designation</button>
      @endcan
    </div>
  </div>
  <div data-table-target>@include('users.designations.partials.table', ['designations' => $designations])</div>
  <div data-pagination-target>@include('components.ajax-pagination', ['paginator' => $designations])</div>
</div>
@canany(['designation_add', 'designation_update'])
  @include('users.designations.partials.modal')
@endcanany
@endsection
