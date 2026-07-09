<div class="modal fade" id="uploadModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="{{ route('files.store') }}" method="POST" enctype="multipart/form-data" data-ajax-form data-large-file-form>
                @csrf
                <input type="hidden" name="_method" value="POST">
                <div class="modal-header">
                    <h5 class="modal-title" data-modal-title-add="Upload New File" data-modal-title-edit="Edit File">Upload New File</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">File Title / Topic <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="title" placeholder="e.g. Dental Anatomy - Chapter 4 Notes" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label">College Year <span class="text-danger">*</span></label>
                            <select class="form-select" name="college_year_id" required data-choices data-placeholder="Select year" data-year-source>
                                <option value="">Select year</option>
                                @foreach($years as $year)
                                    <option value="{{ $year->id }}">{{ $year->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Class <span class="text-danger">*</span></label>
                            <select class="form-select" name="academic_class_id" required data-choices data-placeholder="Select class" data-year-class-select>
                                <option value="">Select class</option>
                                @foreach($classes as $class)
                                    <option value="{{ $class->id }}" data-year="{{ $class->college_year_id }}">{{ $class->name }}{{ $class->year ? ' · '.$class->year->name : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Category <span class="text-danger">*</span></label>
                            <select class="form-select" name="file_category_id" required data-choices data-placeholder="Select category">
                                <option value="">Select category</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" data-choices data-placeholder="Select status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        <div class="col-md-8 d-flex align-items-end">
                            <div class="text-muted small">
                                Single file validation: maximum 500 MB. Total upload limit uses your user capacity first, then General Settings capacity.
                            </div>
                        </div>
                    </div>

                    <label class="form-label">Select File <span class="text-danger">*</span></label>
                    <div class="dropzone" data-dropzone>
                        <input type="file" name="file" hidden data-max-file-mb="500">
                        <i class="bi bi-cloud-arrow-up d-block mb-2"></i>
                        <div class="fw-semibold">Click to browse or drag &amp; drop a file here</div>
                        <div class="text-muted small mt-1">Any file type &middot; video, audio, PPT, DOC, PDF, archive, image and more &middot; up to 500&nbsp;MB</div>
                        <div class="file-picked">
                            <i class="bi bi-file-earmark-check text-brand"></i>
                            <span data-file-name></span>
                        </div>
                    </div>

                    <div class="upload-file-preview d-none" data-upload-file-preview>
                        <div class="upload-file-preview-head">
                            <div>
                                <div class="upload-file-preview-title" data-upload-preview-title>Selected file preview</div>
                                <div class="upload-file-preview-meta" data-upload-preview-meta>—</div>
                            </div>
                            <button type="button" class="btn btn-light btn-sm" data-clear-selected-file>
                                <i class="bi bi-x-lg me-1"></i> Remove
                            </button>
                        </div>
                        <div class="upload-file-preview-body" data-upload-preview-body>
                            <div class="upload-file-preview-empty">Choose a file to preview before upload.</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand">
                        <i class="bi bi-cloud-upload me-1"></i> Upload File
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="viewFileModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">File Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div data-view-icon class="file-icon-tile ft-doc" style="width:56px;height:56px;font-size:1.6rem;"><i class="bi bi-file-earmark"></i></div>
                    <div>
                        <div class="fw-bold" data-view-title>File Details</div>
                        <div class="text-muted small" data-view-meta>—</div>
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-4">
                        <div class="text-muted small">College Year</div>
                        <div class="fw-semibold" data-view-year>—</div>
                    </div>
                    <div class="col-4">
                        <div class="text-muted small">Class</div>
                        <div class="fw-semibold" data-view-class>—</div>
                    </div>
                    <div class="col-4">
                        <div class="text-muted small">Category</div>
                        <div data-view-category>—</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <a href="#" target="_blank" class="btn btn-outline-brand d-none" data-view-preview><i class="bi bi-eye me-1"></i> Preview</a>
                <a href="#" class="btn btn-brand" data-view-download><i class="bi bi-download me-1"></i> Download</a>
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
