@forelse($categories as $category)
    @php
        $categoryPayload = [
            'name' => $category->name,
            'color' => (string) ($category->color ?: 1),
            'description' => $category->description,
            'status' => $category->status,
        ];
    @endphp
    <tr>
        <td>{{ ($categories->currentPage() - 1) * $categories->perPage() + $loop->iteration }}</td>
        <td><span class="chip chip-{{ $category->color ?: 1 }}"><span class="chip-dot"></span>{{ $category->name }}</span></td>
        <td class="text-secondary">{{ $category->description ?: '—' }}</td>
        <td>{{ number_format($category->files_count ?? 0) }} Files</td>
        <td>
            <span class="status-pill {{ $category->status === 'active' ? 'is-active' : 'is-inactive' }}">
                <i class="bi bi-circle-fill"></i> {{ ucfirst($category->status) }}
            </span>
        </td>
        <td>
            <div class="row-actions">
                @can('file_update')
                    <button class="btn-icon text-brand" title="Edit" type="button"
                        onclick='fillModalForm("categoryModal", @json($categoryPayload), "{{ route('files.categories.update', $category) }}", "PUT")'>
                        <i class="bi bi-pencil"></i>
                    </button>
                @endcan
                @can('file_delete')
                    <form action="{{ route('files.categories.destroy', $category) }}" method="POST" data-delete-form data-name="{{ $category->name }}">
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
        <td colspan="6">
            <div class="empty-state py-4">
                <i class="bi bi-inbox"></i>
                <div class="fw-semibold">No categories found</div>
                <div class="small">Create a file category to start organizing academic files.</div>
            </div>
        </td>
    </tr>
@endforelse
