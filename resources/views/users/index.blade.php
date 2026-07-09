@extends('master.master')
@section('title', 'Teachers')
@section('page_title', 'User Management')
@section('content')
<ul class="nav nav-pills pdc-tabs mb-3">
    <li class="nav-item"><a class="nav-link active" href="{{ route('users.teachers.index') }}"><i class="bi bi-person-badge me-1"></i> Teachers</a></li>
    <li class="nav-item"><a class="nav-link" href="{{ route('users.designations.index') }}"><i class="bi bi-person-lines-fill me-1"></i> Designations</a></li>
</ul>

<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-4"><div class="card h-100"><div class="stat-tile"><div class="stat-icon icon-tint-1"><i class="bi bi-person-badge-fill"></i></div><div><div class="stat-value">{{ $teachers->total() }}</div><div class="stat-label">Total Teachers</div></div></div></div></div>
  <div class="col-sm-6 col-xl-4"><div class="card h-100"><div class="stat-tile"><div class="stat-icon icon-tint-2"><i class="bi bi-person-check-fill"></i></div><div><div class="stat-value">{{ \App\Models\User::where('user_type','teacher')->where('status','active')->count() }}</div><div class="stat-label">Active Teachers</div></div></div></div></div>
  <div class="col-sm-6 col-xl-4"><div class="card h-100"><div class="stat-tile"><div class="stat-icon icon-tint-5"><i class="bi bi-cloud-upload-fill"></i></div><div><div class="stat-value">{{ \App\Models\AcademicFile::count() }}</div><div class="stat-label">Files Uploaded by Teachers</div></div></div></div></div>
</div>

<div class="card table-card" data-ajax-table data-url="{{ route('users.teachers.index') }}" data-search-input="#teacherSearch">
  <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
    <span>All Teachers</span>
    <div class="d-flex align-items-center gap-2">
      <input type="text" class="form-control form-control-sm js-ajax-search" id="teacherSearch" style="width:220px" placeholder="Search teachers..." value="{{ request('search') }}">
      <button type="button" class="btn btn-brand btn-sm" data-bs-toggle="modal" data-bs-target="#teacherModal" onclick="prepareAddModal('teacherModal', '{{ route('users.teachers.store') }}')">
        <i class="bi bi-plus-lg me-1"></i> Add Teacher
      </button>
    </div>
  </div>
  <div data-table-target>
      @include('users.teachers.partials.table', ['teachers' => $teachers])
  </div>
  <div data-pagination-target>
      @include('components.ajax-pagination', ['paginator' => $teachers])
  </div>
</div>

@include('users.teachers.partials.modal')
@endsection
