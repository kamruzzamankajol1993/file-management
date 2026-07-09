@extends('master.master')
@section('title', $title)
@section('page_title', $title)
@section('content')
<div class="card">
  <div class="card-header d-flex align-items-center justify-content-between"><span>{{ $title }}</span><span class="badge bg-warning-subtle text-warning">Structure Ready</span></div>
  <div class="card-body">
    <div class="row g-3 align-items-center">
      <div class="col-md-8">
        <h5 class="mb-2">{{ $title }} module files are prepared.</h5>
        <p class="text-muted mb-0">Model, migration, controller and route structure has been created for this module. Dynamic CRUD will be completed in the next step as planned.</p>
      </div>
      <div class="col-md-4 text-md-end"><i class="bi bi-tools" style="font-size:4rem;color:var(--brand-primary);"></i></div>
    </div>
  </div>
</div>
@endsection
