<div class="table-responsive">
  <table class="table align-middle" id="sessionsTable">
    <thead>
      <tr>
        <th style="width:70px;">SL</th>
        <th>Session</th>
        <th>Start Date</th>
        <th>End Date</th>
        <th>College Years</th>
        <th>Status</th>
        <th class="text-end">Actions</th>
      </tr>
    </thead>
    <tbody>
      @forelse($sessions as $session)
        @php($payload = [
            'name' => $session->name,
            'start_date' => $session->start_date?->format('Y-m-d'),
            'end_date' => $session->end_date?->format('Y-m-d'),
            'status' => $session->status,
        ])
        <tr>
          <td class="text-muted fw-semibold">{{ (($sessions->currentPage() - 1) * $sessions->perPage()) + $loop->iteration }}</td>
          <td class="fw-semibold">{{ $session->name }}</td>
          <td>{{ $session->start_date?->format('d M Y') ?: '—' }}</td>
          <td>{{ $session->end_date?->format('d M Y') ?: '—' }}</td>
          <td>{{ $session->years_count ?? 0 }} Years</td>
          <td>
            <span class="status-pill {{ $session->status === 'active' ? 'is-active' : 'is-inactive' }}">
              <i class="bi bi-circle-fill"></i> {{ ucfirst($session->status) }}
            </span>
          </td>
          <td>
            <div class="row-actions justify-content-end">
              @can('session_update')
                <button class="btn-icon text-brand" type="button" title="Edit" onclick='fillModalForm("sessionModal", @json($payload), "{{ route('academic.sessions.update', $session) }}", "PUT")'>
                  <i class="bi bi-pencil"></i>
                </button>
              @endcan
              @can('session_delete')
                <form action="{{ route('academic.sessions.destroy', $session) }}" method="POST" data-delete-form data-name="{{ $session->name }}">
                  @csrf @method('DELETE')
                  <button class="btn-icon text-danger" type="submit" title="Delete"><i class="bi bi-trash"></i></button>
                </form>
              @endcan
              @cannot('session_update')
                @cannot('session_delete')
                  <span class="text-muted">—</span>
                @endcannot
              @endcannot
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="7" class="text-center text-muted py-4">No sessions found.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
