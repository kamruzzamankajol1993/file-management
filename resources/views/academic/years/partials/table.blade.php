<div class="table-responsive">
  <table class="table align-middle" id="yearsTable">
    <thead>
      <tr>
        <th style="width:70px;">SL</th>
        <th>Year Name</th>
        <th>Session</th>
        <th>Total Classes</th>
        <th>Status</th>
        <th class="text-end">Actions</th>
      </tr>
    </thead>
    <tbody>
      @forelse($years as $year)
        @php($payload = [
            'name' => $year->name,
            'session_id' => $year->session_id ? (string) $year->session_id : '',
            'description' => $year->description,
            'status' => $year->status,
        ])
        <tr>
          <td class="text-muted fw-semibold">{{ (($years->currentPage() - 1) * $years->perPage()) + $loop->iteration }}</td>
          <td>
            <div class="fw-semibold">{{ $year->name }}</div>
            @if($year->description)
              <div class="text-muted small">{{ \Illuminate\Support\Str::limit($year->description, 80) }}</div>
            @endif
          </td>
          <td>{{ $year->session?->name ?: '—' }}</td>
          <td>{{ $year->classes_count ?? 0 }} Classes</td>
          <td>
            <span class="status-pill {{ $year->status === 'active' ? 'is-active' : 'is-inactive' }}">
              <i class="bi bi-circle-fill"></i> {{ ucfirst($year->status) }}
            </span>
          </td>
          <td>
            <div class="row-actions justify-content-end">
              @can('year_update')
                <button class="btn-icon text-brand" title="Edit" type="button" onclick='fillModalForm("yearModal", @json($payload), "{{ route('academic.years.update', $year) }}", "PUT")'>
                  <i class="bi bi-pencil"></i>
                </button>
              @endcan
              @can('year_delete')
                <form action="{{ route('academic.years.destroy', $year) }}" method="POST" data-delete-form data-name="{{ $year->name }}">
                  @csrf @method('DELETE')
                  <button class="btn-icon text-danger" title="Delete" type="submit"><i class="bi bi-trash"></i></button>
                </form>
              @endcan
              @cannot('year_update')
                @cannot('year_delete')
                  <span class="text-muted">—</span>
                @endcannot
              @endcannot
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="6" class="text-center text-muted py-4">No college years found.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
