@extends('master.master')
@section('title', 'Dashboard')
@section('page_title', 'Dashboard')
@section('content')
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="stat-tile"><div class="stat-icon icon-tint-1"><i class="bi bi-calendar3"></i></div><div class="flex-grow-1"><div class="stat-top"><div class="stat-value">6</div><span class="stat-trend up"><i class="bi bi-arrow-up-short"></i>4.2%</span></div><div class="stat-label">College Years</div></div></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="stat-tile"><div class="stat-icon icon-tint-2"><i class="bi bi-collection"></i></div><div class="flex-grow-1"><div class="stat-top"><div class="stat-value">18</div><span class="stat-trend up"><i class="bi bi-arrow-up-short"></i>2.1%</span></div><div class="stat-label">Total Classes</div></div></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="stat-tile"><div class="stat-icon icon-tint-3"><i class="bi bi-tags-fill"></i></div><div class="flex-grow-1"><div class="stat-top"><div class="stat-value">8</div><span class="stat-trend down"><i class="bi bi-arrow-down-short"></i>1.4%</span></div><div class="stat-label">File Categories</div></div></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="stat-tile"><div class="stat-icon icon-tint-5"><i class="bi bi-folder2-open"></i></div><div class="flex-grow-1"><div class="stat-top"><div class="stat-value">1,284</div><span class="stat-trend up"><i class="bi bi-arrow-up-short"></i>12.6%</span></div><div class="stat-label">Total Files Uploaded</div></div></div></div></div>
</div>
<div class="row g-3">
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center"><span>System Overview</span><span class="badge bg-success-subtle text-success">Static</span></div>
      <div class="card-body">
        <p class="text-muted mb-0">Dashboard will remain static for this first step as requested. User Management, Settings, Role and Permission modules are dynamic now.</p>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header">Quick Links</div>
      <div class="card-body d-grid gap-2">
        <a class="btn btn-outline-brand" href="{{ route('users.teachers.index') }}"><i class="bi bi-person-badge me-1"></i> Manage Teachers</a>
        <a class="btn btn-outline-brand" href="{{ route('settings.roles.index') }}"><i class="bi bi-shield-lock me-1"></i> Manage Roles</a>
        <a class="btn btn-outline-brand" href="{{ route('settings.general.edit') }}"><i class="bi bi-gear me-1"></i> General Settings</a>
      </div>
    </div>
  </div>
</div>
@endsection
