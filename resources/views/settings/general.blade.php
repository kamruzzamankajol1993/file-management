@extends('master.master')
@section('title', 'General Settings')
@section('page_title', 'General Settings')
@section('content')
<div class="row g-3">
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">System Information</div>
      <div class="card-body">
        <form action="{{ route('settings.general.update') }}" method="POST" enctype="multipart/form-data">
          @csrf
          <div class="row g-3">
            <div class="col-md-8"><label class="form-label">System Name <span class="text-danger">*</span></label><input type="text" name="system_name" class="form-control" value="{{ old('system_name', $setting->system_name) }}" required></div>
            <div class="col-md-4"><label class="form-label">Short Name</label><input type="text" name="short_name" class="form-control" value="{{ old('short_name', $setting->short_name) }}"></div>
            <div class="col-md-6"><label class="form-label">Support Email</label><input type="email" name="support_email" class="form-control" value="{{ old('support_email', $setting->support_email) }}"></div>
            <div class="col-md-6"><label class="form-label">Support Phone</label><input type="text" name="support_phone" class="form-control" value="{{ old('support_phone', $setting->support_phone) }}"></div>
            <div class="col-md-6"><label class="form-label">Global Max File Upload Capacity (MB) <span class="text-danger">*</span></label><input type="number" name="max_file_upload_capacity_mb" class="form-control" value="{{ old('max_file_upload_capacity_mb', $setting->max_file_upload_capacity_mb) }}" min="1" required></div>
            <div class="col-md-6"><label class="form-label">Footer Text</label><input type="text" name="footer_text" class="form-control" value="{{ old('footer_text', $setting->footer_text) }}"></div>
            <div class="col-12"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="2">{{ old('address', $setting->address) }}</textarea></div>
            <div class="col-md-6"><label class="form-label">Logo</label><input type="file" name="logo" class="form-control" accept="image/*">@if($setting->logo)<img src="{{ asset($setting->logo) }}" class="logo-preview mt-2" alt="logo">@endif</div>
            <div class="col-md-6"><label class="form-label">Icon</label><input type="file" name="icon" class="form-control" accept="image/*">@if($setting->icon)<img src="{{ asset($setting->icon) }}" class="logo-preview mt-2" alt="icon">@endif</div>
          </div>
          <div class="mt-4"><button class="btn btn-brand" type="submit"><i class="bi bi-check2 me-1"></i> Save Settings</button></div>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card h-100">
      <div class="card-header">Upload Rule</div>
      <div class="card-body">
        <p class="text-muted">Global capacity works as default. Teacher profile has user-wise capacity field; if blank, this global value will be used.</p>
        <div class="alert alert-info mb-0"><i class="bi bi-info-circle me-1"></i> Images are stored inside <code>public/uploads</code>. Google Drive upload is not used.</div>
      </div>
    </div>
  </div>
</div>
@endsection
