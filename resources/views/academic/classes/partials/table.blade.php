<div class="table-responsive">
  <table class="table align-middle" id="classesTable">
    <thead>
      <tr>
        <th style="width:70px;">SL</th>
        <th>Class Name</th>
        <th>College Year</th>
        <th>Total Files</th>
        <th>Status</th>
        <th class="text-end">Actions</th>
      </tr>
    </thead>
    <tbody>
      @forelse($classes as $class)
        @php($payload = [
            'college_year_id' => $class->college_year_id ? (string) $class->college_year_id : '',
            'name' => $class->name,
            'status' => $class->status,
        ])
        <tr>
          <td class="text-muted fw-semibold">{{ (($classes->currentPage() - 1) * $classes->perPage()) + $loop->iteration }}</td>
          <td class="fw-semibold">{{ $class->name }}</td>
          <td>
            @if($class->year)
              <span class="chip chip-{{ (($class->college_year_id ?? 1) % 6) + 1 }}">
                <span class="chip-dot"></span>{{ $class->year->name }}
              </span>
              @if($class->year->session)
                <div class="text-muted small mt-1">{{ $class->year->session->name }}</div>
              @endif
            @else
              —
            @endif
          </td>
          <td>{{ $class->files_count ?? 0 }} Files</td>
          <td>
            <span class="status-pill {{ $class->status === 'active' ? 'is-active' : 'is-inactive' }}">
              <i class="bi bi-circle-fill"></i> {{ ucfirst($class->status) }}
            </span>
          </td>
          <td>
            <div class="row-actions justify-content-end">
              @can('class_update')
                <button class="btn-icon text-brand" title="Edit" type="button" onclick='fillModalForm("classModal", @json($payload), "{{ route('academic.classes.update', $class) }}", "PUT")'>
                  <i class="bi bi-pencil"></i>
                </button>
              @endcan
              @can('class_delete')
                <form action="{{ route('academic.classes.destroy', $class) }}" method="POST" data-delete-form data-name="{{ $class->name }}">
                  @csrf @method('DELETE')
                  <button class="btn-icon text-danger" title="Delete" type="submit"><i class="bi bi-trash"></i></button>
                </form>
              @endcan
              @cannot('class_update')
                @cannot('class_delete')
                  <span class="text-muted">—</span>
                @endcannot
              @endcannot
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="6" class="text-center text-muted py-4">No classes found.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
