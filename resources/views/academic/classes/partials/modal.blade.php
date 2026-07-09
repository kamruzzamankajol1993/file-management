<div class="modal fade" id="classModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="{{ route('academic.classes.store') }}" method="POST" data-ajax-form>
        @csrf
        <input type="hidden" name="_method" value="POST">
        <div class="modal-header">
          <h5 class="modal-title">Class</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">College Year <span class="text-danger">*</span></label>
            <select name="college_year_id" class="form-select" data-choices data-placeholder="Select year" required>
              <option value="">Select year</option>
              @foreach($years as $year)
                <option value="{{ $year->id }}">{{ $year->name }}{{ $year->session ? ' — '.$year->session->name : '' }}</option>
              @endforeach
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Class Name <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" placeholder="e.g. Class A" required>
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
          <button type="submit" class="btn btn-brand">Save Class</button>
        </div>
      </form>
    </div>
  </div>
</div>
