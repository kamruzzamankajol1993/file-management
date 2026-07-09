@extends('master.master')
@section('title', 'Roles')
@section('page_title', 'Roles')
@section('content')
<div class="card table-card" data-ajax-table data-url="{{ route('settings.roles.index') }}" data-search-input="#roleSearch">
  <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
    <span>Role & Permission Assignment</span>
    <div class="d-flex align-items-center gap-2"><input id="roleSearch" type="text" class="form-control form-control-sm" style="width:230px" placeholder="Search role..." value="{{ request('search') }}"><button type="button" class="btn btn-brand btn-sm" data-bs-toggle="modal" data-bs-target="#roleModal" onclick="prepareAddModal('roleModal', '{{ route('settings.roles.store') }}')"><i class="bi bi-plus-lg me-1"></i> Add Role</button></div>
  </div>
  <div data-table-target>@include('settings.roles.partials.table', ['roles'=>$roles])</div>
  <div data-pagination-target>@include('components.ajax-pagination', ['paginator'=>$roles])</div>
</div>
@include('settings.roles.partials.modal')
@endsection
