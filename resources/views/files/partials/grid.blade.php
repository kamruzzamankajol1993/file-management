@forelse($files as $file)
    @php
        $categoryColor = $file->category?->color ?: 1;
        $payload = [
            'title' => $file->title,
            'college_year_id' => (string) $file->college_year_id,
            'academic_class_id' => (string) $file->academic_class_id,
            'file_category_id' => (string) $file->file_category_id,
            'status' => $file->status,
        ];
        $meta = $file->size_label.' · Uploaded '.$file->created_at?->format('M d, Y');
    @endphp
    <div class="file-card">
        <div class="file-card-top">
            <div class="file-icon-tile {{ $file->icon_class }}"><i class="bi {{ $file->icon_name }}"></i></div>
            <div class="dropdown">
                <button class="btn-icon" data-bs-toggle="dropdown" type="button"><i class="bi bi-three-dots-vertical"></i></button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm small">
                    @can('file_view')
                        <li><a class="dropdown-item" href="#" data-file-view
                            data-title="{{ e($file->title) }}"
                            data-meta="{{ e($meta) }}"
                            data-year="{{ e($file->year?->name ?: '—') }}"
                            data-class="{{ e($file->academicClass?->name ?: '—') }}"
                            data-category="{{ e($file->category?->name ?: 'Uncategorized') }}"
                            data-category-class="chip-{{ $categoryColor }}"
                            data-icon-class="{{ $file->icon_class }}"
                            data-icon-name="{{ $file->icon_name }}"
                            data-download="{{ route('files.download', $file) }}"
                        @if($file->is_previewable) data-preview="{{ route('files.preview', $file) }}" @endif><i class="bi bi-eye me-2"></i>View</a></li>
                        @if($file->is_previewable)
                        <li><a class="dropdown-item" target="_blank" href="{{ route('files.preview', $file) }}"><i class="bi bi-box-arrow-up-right me-2"></i>Preview</a></li>
                        @endif
                        <li><a class="dropdown-item" href="{{ route('files.download', $file) }}"><i class="bi bi-download me-2"></i>Download</a></li>
                    @endcan
                    @can('file_update')
                        <li><a class="dropdown-item" href="#" onclick='event.preventDefault(); fillModalForm("uploadModal", @json($payload), "{{ route('files.update', $file) }}", "PUT")'><i class="bi bi-pencil me-2"></i>Edit</a></li>
                    @endcan
                    @can('file_delete')
                        <li>
                            <form action="{{ route('files.destroy', $file) }}" method="POST" data-delete-form data-name="{{ $file->title }}">
                                @csrf
                                @method('DELETE')
                                <button class="dropdown-item text-danger" type="submit"><i class="bi bi-trash me-2"></i>Delete</button>
                            </form>
                        </li>
                    @endcan
                </ul>
            </div>
        </div>
        <p class="file-name">{{ $file->title }}</p>
        <div class="file-meta">{{ $file->size_label }} &middot; {{ $file->created_at?->format('M d, Y') }}</div>
        <div class="file-tags">
            <span class="chip chip-{{ $categoryColor }}"><span class="chip-dot"></span>{{ $file->category?->name ?: 'Uncategorized' }}</span>
        </div>
        <div class="file-foot">
            <span class="text-muted small">{{ $file->year?->name ?: '—' }} &middot; {{ $file->academicClass?->name ?: '—' }}</span>
        </div>
    </div>
@empty
    <div class="card">
        <div class="empty-state">
            <i class="bi bi-inbox"></i>
            <div class="fw-semibold">No files match your filters</div>
            <div class="small">Try a different year, class, category or search term.</div>
        </div>
    </div>
@endforelse
