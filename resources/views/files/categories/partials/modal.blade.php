<div class="modal fade" id="categoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('files.categories.store') }}" method="POST" data-ajax-form>
                @csrf
                <input type="hidden" name="_method" value="POST">
                <div class="modal-header">
                    <h5 class="modal-title" data-modal-title-add="Add File Category" data-modal-title-edit="Edit File Category">Add File Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Category Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" placeholder="e.g. Lecture Notes" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Color Tag</label>
                        <div class="d-flex gap-2" role="radiogroup" aria-label="Category color">
                            @foreach(range(1, 6) as $color)
                                <input type="radio" class="btn-check" name="color" id="categoryColor{{ $color }}" value="{{ $color }}" autocomplete="off" @checked($color === 1)>
                                <label class="btn-icon" for="categoryColor{{ $color }}" style="background:var(--series-{{ $color }});border-color:var(--series-{{ $color }});"></label>
                            @endforeach
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="2" placeholder="Short description of this category"></textarea>
                    </div>

                    <div class="mb-1">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status" data-choices data-placeholder="Select status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand">Save Category</button>
                </div>
            </form>
        </div>
    </div>
</div>
