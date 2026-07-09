@extends('master.master')
@section('title', 'General Settings')
@section('page_title', 'General Settings')

@section('content')
<div class="row g-3">
  <div class="col-12">
    <div class="card">
      <div class="card-header">System Information</div>
      <div class="card-body">
        <form action="{{ route('settings.general.update') }}" method="POST" enctype="multipart/form-data">
          @csrf
          <div class="row g-3">
            <div class="col-md-8">
              <label class="form-label">System Name <span class="text-danger">*</span></label>
              <input type="text" name="system_name" class="form-control" value="{{ old('system_name', $setting->system_name) }}" required>
            </div>

            <div class="col-md-4">
              <label class="form-label">Short Name</label>
              <input type="text" name="short_name" class="form-control" value="{{ old('short_name', $setting->short_name) }}">
            </div>

            <div class="col-md-6">
              <label class="form-label">Support Email</label>
              <input type="email" name="support_email" class="form-control" value="{{ old('support_email', $setting->support_email) }}">
            </div>

            <div class="col-md-6">
              <label class="form-label">Support Phone</label>
              <input type="text" name="support_phone" class="form-control" value="{{ old('support_phone', $setting->support_phone) }}">
            </div>

            <div class="col-md-6">
              <label class="form-label">Global Max File Upload Capacity (MB) <span class="text-danger">*</span></label>
              <input type="number" name="max_file_upload_capacity_mb" class="form-control" value="{{ old('max_file_upload_capacity_mb', $setting->max_file_upload_capacity_mb) }}" min="1" required>
            </div>

            <div class="col-md-6">
              <label class="form-label">Footer Text</label>
              <input type="text" name="footer_text" class="form-control" value="{{ old('footer_text', $setting->footer_text) }}">
            </div>

            <div class="col-12">
              <label class="form-label">Address</label>
              <textarea name="address" class="form-control" rows="2">{{ old('address', $setting->address) }}</textarea>
            </div>

            <div class="col-md-6">
              <div class="setting-image-card h-100">
                <label class="form-label">Logo</label>
                <input
                  type="file"
                  name="logo"
                  id="logoInput"
                  class="form-control"
                  accept="image/png,image/jpeg,image/webp"
                  data-image-preview="#logoPreview">

                <div class="image-preview-box mt-2">
                  <img
                    id="logoPreview"
                    src="{{ $setting->logo ? asset('public/'.$setting->logo) : asset('public/assets/images/default-logo.png') }}"
                    class="logo-preview logo-preview-wide"
                    alt="Logo preview">
                </div>
                
              </div>
            </div>

            <div class="col-md-6">
              <div class="setting-image-card h-100">
                <label class="form-label">Icon</label>
                <input
                  type="file"
                  name="icon"
                  id="iconInput"
                  class="form-control"
                  accept="image/png,image/jpeg,image/webp"
                  data-image-preview="#iconPreview">

                <div class="image-preview-box mt-2">
                  <img
                    id="iconPreview"
                    src="{{ $setting->icon ? asset('public/'.$setting->icon) : asset('public/assets/images/default-icon.png') }}"
                    class="logo-preview icon-preview"
                    alt="Icon preview">
                </div>

              </div>
            </div>
          </div>

          <div class="mt-4">
            <button class="btn btn-brand" type="submit"><i class="bi bi-check2 me-1"></i> Save Settings</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    function bindImagePreview(inputId, previewId) {
        const input = document.getElementById(inputId);
        const preview = document.getElementById(previewId);
        if (!input || !preview) return;

        input.addEventListener('change', function () {
            const file = input.files && input.files[0];
            if (!file) return;

            const allowedTypes = ['image/png', 'image/jpeg', 'image/webp'];
            if (!allowedTypes.includes(file.type)) {
                input.value = '';
                if (window.Swal) {
                    Swal.fire('Invalid Image', 'Only PNG, JPG, JPEG or WEBP image is allowed.', 'warning');
                } else {
                    alert('Only PNG, JPG, JPEG or WEBP image is allowed.');
                }
                return;
            }

            const reader = new FileReader();
            reader.onload = function (event) {
                preview.src = event.target.result;
            };
            reader.readAsDataURL(file);
        });
    }

    bindImagePreview('logoInput', 'logoPreview');
    bindImagePreview('iconInput', 'iconPreview');
});
</script>
@endpush
