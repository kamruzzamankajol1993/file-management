<div class="table-responsive">
  <table class="table align-middle" id="designationsTable">
    <thead>
      <tr>
        <th style="width:70px;">SL</th>
        <th>Name</th>
        <th>Description</th>
        <th>Teachers</th>
        <th>Sort</th>
        <th>Status</th>
        <th class="text-end">Actions</th>
      </tr>
    </thead>
    <tbody>
    @forelse($designations as $designation)
      @php($payload = [
          'name' => $designation->name,
          'description' => $designation->description,
          'sort_order' => $designation->sort_order,
          'status' => $designation->status,
      ])
      <tr>
        <td class="text-muted fw-semibold">
          {{ (($designations->currentPage() - 1) * $designations->perPage()) + $loop->iteration }}
        </td>
        <td class="fw-semibold">{{ $designation->name }}</td>
        <td class="text-muted">{{ $designation->description ?: '—' }}</td>
        <td>{{ $designation->users_count ?? 0 }}</td>
        <td>{{ $designation->sort_order }}</td>
        <td>
          <span class="status-pill {{ $designation->status === 'active' ? 'is-active' : 'is-inactive' }}">
            <i class="bi bi-circle-fill"></i> {{ ucfirst($designation->status) }}
          </span>
        </td>
        <td>
          <div class="row-actions justify-content-end">
            @can('designation_update')
              <button class="btn-icon text-brand" type="button" onclick='fillModalForm("designationModal", @json($payload), "{{ route('users.designations.update', $designation) }}", "PUT")'>
                <i class="bi bi-pencil"></i>
              </button>
            @endcan
            @can('designation_delete')
              <form action="{{ route('users.designations.destroy', $designation) }}" method="POST" data-delete-form data-name="{{ $designation->name }}">
                @csrf @method('DELETE')
                <button class="btn-icon text-danger" type="submit"><i class="bi bi-trash"></i></button>
              </form>
            @endcan
            @cannot('designation_update')
              @cannot('designation_delete')
                <span class="text-muted">—</span>
              @endcannot
            @endcannot
          </div>
        </td>
      </tr>
    @empty
      <tr><td colspan="7" class="text-center text-muted py-4">No designations found.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
