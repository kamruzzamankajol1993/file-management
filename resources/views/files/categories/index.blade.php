@extends('master.master')
@section('title', $title)
@section('page_title', $title)

@section('content')
<div class="card table-card" data-ajax-table data-url="{{ route('files.categories.index') }}" data-search-input="#categorySearchInput">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span>All File Categories</span>
        <div class="d-flex align-items-center gap-2">
            <input type="text" id="categorySearchInput" class="form-control form-control-sm" style="width:220px" placeholder="Search categories...">
            @can('file_add')
                <button type="button" class="btn btn-brand btn-sm" onclick="prepareAddModal('categoryModal', '{{ route('files.categories.store') }}')">
                    <i class="bi bi-plus-lg me-1"></i> Add Category
                </button>
            @endcan
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle" id="categoriesTable">
            <thead>
                <tr>
                    <th style="width:60px;">SL</th>
                    <th>Category</th>
                    <th>Description</th>
                    <th>Total Files</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody data-table-target>
                @include('files.categories.partials.table', ['categories' => $categories])
            </tbody>
        </table>
    </div>

    <div class="card-body py-3" data-pagination-target>
        @include('components.ajax-pagination', ['paginator' => $categories])
    </div>
</div>

@include('files.categories.partials.modal')
@endsection
