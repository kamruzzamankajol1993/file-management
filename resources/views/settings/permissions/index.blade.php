@extends('master.master')
@section('title', 'Permissions')
@section('page_title', 'Permissions')
@section('content')
<div class="card table-card" data-ajax-table data-url="{{ route('settings.permissions.index') }}" data-search-input="#permissionSearch">
  <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
    <span>Permission Table</span>
    <div class="d-flex align-items-center gap-2"><input id="permissionSearch" type="text" class="form-control form-control-sm" style="width:230px" placeholder="Search permission/group..." value="{{ request('search') }}"><button type="button" class="btn btn-brand btn-sm" data-bs-toggle="modal" data-bs-target="#permissionModal" onclick="prepareAddModal('permissionModal', '{{ route('settings.permissions.store') }}')"><i class="bi bi-plus-lg me-1"></i> Add Permission</button></div>
  </div>
  <div data-table-target>@include('settings.permissions.partials.table', ['permissions'=>$permissions])</div>
  <div data-pagination-target>@include('components.ajax-pagination', ['paginator'=>$permissions])</div>
</div>
@include('settings.permissions.partials.modal')
@endsection
