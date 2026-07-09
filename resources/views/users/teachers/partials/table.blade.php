<div class="table-responsive">
  <table class="table align-middle" id="teachersTable">
    <thead>
      <tr>
        <th style="width:70px;">SL</th>
        <th>Teacher</th>
        <th>Contact</th>
        <th>Designation</th>
        <th>Upload Capacity</th>
        <th>Uploads</th>
        <th>Status</th>
        <th class="text-end">Actions</th>
      </tr>
    </thead>
    <tbody>
      @forelse($teachers as $teacher)
        @php($payload = [
            'name' => $teacher->name,
            'email' => $teacher->email,
            'phone' => $teacher->phone,
            'designation_id' => $teacher->designation_id ? (string) $teacher->designation_id : '',
            'status' => $teacher->status,
            'max_file_upload_capacity_mb' => $teacher->max_file_upload_capacity_mb,
            'roles' => $teacher->roles->pluck('name')->values()->all(),
            'photo_url' => $teacher->photo ? asset('public/' .$teacher->photo) : null,
        ])
        <tr>
          <td class="text-muted fw-semibold">
            {{ (($teachers->currentPage() - 1) * $teachers->perPage()) + $loop->iteration }}
          </td>
          <td class="d-flex align-items-center gap-2">
            @if($teacher->photo)
              <img src="{{ asset('public/' .$teacher->photo) }}" class="avatar-circle avatar-circle-sm" alt="{{ $teacher->name }}" style="object-fit:cover;">
            @else
              <div class="avatar-circle avatar-circle-sm">{{ $teacher->initials }}</div>
            @endif
            <div>
              <div class="fw-semibold">{{ $teacher->name }}</div>
              <div class="text-muted small">Joined {{ $teacher->created_at?->format('M d, Y') }}</div>
            </div>
          </td>
          <td>
            <div>{{ $teacher->email }}</div>
            <div class="text-muted small">{{ $teacher->phone ?: '—' }}</div>
          </td>
          <td>{{ $teacher->designation?->name ?: '—' }}</td>
          <td>{{ $teacher->max_file_upload_capacity_mb ? $teacher->max_file_upload_capacity_mb.' MB' : 'Global' }}</td>
          <td>{{ $teacher->uploaded_files_count ?? 0 }} Files</td>
          <td>
            <span class="status-pill {{ $teacher->status === 'active' ? 'is-active' : 'is-inactive' }}">
              <i class="bi bi-circle-fill"></i> {{ ucfirst($teacher->status) }}
            </span>
          </td>
          <td>
            <div class="row-actions justify-content-end">
              @can('teacher_update')
                <button class="btn-icon text-brand" title="Edit" type="button" onclick='fillModalForm("teacherModal", @json($payload), "{{ route('users.teachers.update', $teacher) }}", "PUT")'>
                  <i class="bi bi-pencil"></i>
                </button>
              @endcan
              @can('teacher_delete')
                <form action="{{ route('users.teachers.destroy', $teacher) }}" method="POST" data-delete-form data-name="{{ $teacher->name }}">
                  @csrf @method('DELETE')
                  <button class="btn-icon text-danger" title="Delete" type="submit"><i class="bi bi-trash"></i></button>
                </form>
              @endcan
              @cannot('teacher_update')
                @cannot('teacher_delete')
                  <span class="text-muted">—</span>
                @endcannot
              @endcannot
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="8" class="text-center text-muted py-4">No teachers found.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
