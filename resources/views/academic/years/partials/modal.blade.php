<div class="modal fade" id="yearModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="{{ route('academic.years.store') }}" method="POST" data-ajax-form>
        @csrf
        <input type="hidden" name="_method" value="POST">
        <div class="modal-header">
          <h5 class="modal-title">College Year</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Year Name <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" placeholder="e.g. 1st Year (BDS)" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Session <span class="text-danger">*</span></label>
            <select name="session_id" class="form-select" data-choices data-placeholder="Select session" required>
              <option value="">Select session</option>
              @foreach($sessions as $session)
                <option value="{{ $session->id }}">{{ $session->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="3" placeholder="Optional short note about this year"></textarea>
          </div>
          <div class="mb-1">
            <label class="form-label">Status</label>
            <select name="status" class="form-select" data-choices data-placeholder="Select status">
              <option value="active">Active</option>
              <option value="inactive">Inactive</option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-brand">Save Year</button>
        </div>
      </form>
    </div>
  </div>
</div>
