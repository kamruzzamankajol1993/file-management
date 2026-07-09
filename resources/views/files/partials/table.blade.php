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
    <tr>
        <td class="d-flex align-items-center gap-2">
            <div class="file-icon-tile {{ $file->icon_class }}"><i class="bi {{ $file->icon_name }}"></i></div>
            <div>
                <div class="fw-semibold">{{ $file->title }}</div>
                <div class="text-muted small">{{ $file->file_name ?: 'No file name' }}</div>
            </div>
        </td>
        <td>{{ $file->year?->name ?: '—' }}</td>
        <td>{{ $file->academicClass?->name ?: '—' }}</td>
        <td><span class="chip chip-{{ $categoryColor }}"><span class="chip-dot"></span>{{ $file->category?->name ?: 'Uncategorized' }}</span></td>
        <td>{{ $file->created_at?->format('M d, Y') }}</td>
        <td>{{ $file->size_label }}</td>
        <td>
            <div class="row-actions">
                @can('file_view')
                    <button class="btn-icon" title="Details" type="button"
                        data-file-view
                        data-title="{{ e($file->title) }}"
                        data-meta="{{ e($meta) }}"
                        data-year="{{ e($file->year?->name ?: '—') }}"
                        data-class="{{ e($file->academicClass?->name ?: '—') }}"
                        data-category="{{ e($file->category?->name ?: 'Uncategorized') }}"
                        data-category-class="chip-{{ $categoryColor }}"
                        data-icon-class="{{ $file->icon_class }}"
                        data-icon-name="{{ $file->icon_name }}"
                        data-download="{{ route('files.download', $file) }}"
                        @if($file->is_previewable) data-preview="{{ route('files.preview', $file) }}" @endif>
                        <i class="bi bi-eye"></i>
                    </button>
                    @if($file->is_previewable)
                        <a class="btn-icon" title="Preview" target="_blank" href="{{ route('files.preview', $file) }}"><i class="bi bi-box-arrow-up-right"></i></a>
                    @endif
                    <a class="btn-icon" title="Download" href="{{ route('files.download', $file) }}"><i class="bi bi-download"></i></a>
                @endcan
                @can('file_update')
                    <button class="btn-icon text-brand" title="Edit" type="button"
                        onclick='fillModalForm("uploadModal", @json($payload), "{{ route('files.update', $file) }}", "PUT")'>
                        <i class="bi bi-pencil"></i>
                    </button>
                @endcan
                @can('file_delete')
                    <form action="{{ route('files.destroy', $file) }}" method="POST" data-delete-form data-name="{{ $file->title }}">
                        @csrf
                        @method('DELETE')
                        <button class="btn-icon text-danger" title="Delete" type="submit"><i class="bi bi-trash"></i></button>
                    </form>
                @endcan
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="7">
            <div class="empty-state py-4">
                <i class="bi bi-inbox"></i>
                <div class="fw-semibold">No files match your filters</div>
                <div class="small">Try a different year, class, category or search term.</div>
            </div>
        </td>
    </tr>
@endforelse
