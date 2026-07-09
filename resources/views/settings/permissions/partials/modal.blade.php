<div class="modal fade" id="permissionModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <form action="{{ route('settings.permissions.store') }}" method="POST" data-ajax-form>
        @csrf
        <input type="hidden" name="_method" value="POST">

        <div class="modal-header">
          <h5 class="modal-title">Permission</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Group Name <span class="text-danger">*</span></label>
            <input type="text" name="group_name" class="form-control" placeholder="Teacher" required>
            <small class="text-muted">Example: Teacher, Designation, Settings, File Management</small>
          </div>

          <div class="mb-2">
            <label class="form-label">Permission Name <span class="text-danger">*</span></label>
            <div data-permission-name-wrapper>
              <div class="permission-name-row d-flex gap-2 mb-2" data-permission-name-row>
                <input
                  type="text"
                  name="permission_names[]"
                  class="form-control"
                  placeholder="teacher_add"
                  required>
                <button type="button" class="btn btn-brand flex-shrink-0" data-add-permission-name title="Add another permission">
                  <i class="bi bi-plus-lg"></i>
                </button>
              </div>
            </div>
            <small class="text-muted">Plus button দিয়ে একই group-এর একাধিক permission একসাথে add করা যাবে। Guard auto <code>web</code> save হবে।</small>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-brand">Save</button>
        </div>
      </form>
    </div>
  </div>
</div>
