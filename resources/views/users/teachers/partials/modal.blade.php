<div class="modal fade" id="teacherModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form action="{{ route('users.teachers.store') }}" method="post" enctype="multipart/form-data" data-ajax-form>
        @csrf
        <input type="hidden" name="_method" value="POST">
        <div class="modal-header">
          <h5 class="modal-title">Teacher Information</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Profile Photo</label>
              <div class="dropzone-mini text-center p-3 border rounded-2">
                <i class="bi bi-cloud-upload fs-2 text-muted"></i>
                <input type="file" name="photo" accept="image/*" class="form-control mt-2">
                <small class="text-muted">JPG, PNG, WEBP. Max 2MB.</small>
              </div>
            </div>
            <div class="col-md-8">
              <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Name <span class="text-danger">*</span></label><input type="text" class="form-control" name="name" placeholder="e.g. Dr. Shafiqur Rahman" required></div>
                <div class="col-md-6"><label class="form-label">Email <span class="text-danger">*</span></label><input type="email" class="form-control" name="email" placeholder="teacher@pioneerdental.edu" required></div>
                <div class="col-md-6"><label class="form-label">Phone</label><input type="text" class="form-control" name="phone" placeholder="01xxx-xxxxxx"></div>
                <div class="col-md-6"><label class="form-label">Designation</label><select class="form-select" name="designation_id"><option value="">Select designation</option>@foreach($designations as $designation)<option value="{{ $designation->id }}">{{ $designation->name }}</option>@endforeach</select></div>
                <div class="col-md-6"><label class="form-label">Password</label><div class="input-icon-group"><input type="password" class="form-control" id="teacherPassword" name="password" placeholder="Set a login password"><i class="bi bi-eye toggle-password" data-target="#teacherPassword"></i></div></div>
                <div class="col-md-6"><label class="form-label">Confirm Password</label><div class="input-icon-group"><input type="password" class="form-control" id="teacherPasswordConfirm" name="password_confirmation" placeholder="Re-enter password"><i class="bi bi-eye toggle-password" data-target="#teacherPasswordConfirm"></i></div></div>
                <div class="col-md-6"><label class="form-label">Max Upload Capacity (MB)</label><input type="number" class="form-control" name="max_file_upload_capacity_mb" placeholder="Blank = global setting"></div>
                <div class="col-md-6"><label class="form-label">Status</label><select class="form-select" name="status"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
                <div class="col-12"><label class="form-label">Assign Roles</label><select class="form-select" name="roles[]" multiple>@foreach($roles as $role)<option value="{{ $role->name }}">{{ $role->name }}</option>@endforeach</select></div>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-brand"><i class="bi bi-check2 me-1"></i> Save Teacher</button></div>
      </form>
    </div>
  </div>
</div>
