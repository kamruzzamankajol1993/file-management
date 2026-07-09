<div class="modal fade" id="sessionModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="{{ route('academic.sessions.store') }}" method="POST" data-ajax-form>
        @csrf
        <input type="hidden" name="_method" value="POST">
        <div class="modal-header">
          <h5 class="modal-title">College Session</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Session Name <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" placeholder="2025-2026" required>
          </div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Start Date</label>
              <input type="text" name="start_date" class="form-control" data-flatpickr placeholder="YYYY-MM-DD">
            </div>
            <div class="col-md-6">
              <label class="form-label">End Date</label>
              <input type="text" name="end_date" class="form-control" data-flatpickr placeholder="YYYY-MM-DD">
            </div>
            <div class="col-md-12">
              <label class="form-label">Status</label>
              <select name="status" class="form-select" data-choices data-placeholder="Select status">
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
              </select>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-brand">Save Session</button>
        </div>
      </form>
    </div>
  </div>
</div>
