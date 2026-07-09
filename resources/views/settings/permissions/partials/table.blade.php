<div class="table-responsive">
  <table class="table align-middle">
    <thead>
      <tr>
        <th style="width:80px;">SL</th>
        <th>Permission</th>
        <th>Group</th>
        <th>Created</th>
        <th class="text-end">Actions</th>
      </tr>
    </thead>
    <tbody>
      @forelse($permissions as $permission)
        @php
          $serial = method_exists($permissions, 'firstItem') && $permissions->firstItem()
              ? $permissions->firstItem() + $loop->index
              : $loop->iteration;
          $payload = [
              'name' => $permission->name,
              'group_name' => $permission->group_name,
              'permission_names' => [$permission->name],
          ];
        @endphp
        <tr>
          <td class="text-muted fw-semibold">{{ $serial }}</td>
          <td class="fw-semibold"><code>{{ $permission->name }}</code></td>
          <td>
            <span class="badge bg-primary-subtle text-primary">
              {{ $permission->group_name ?: 'General' }}
            </span>
          </td>
          <td>{{ $permission->created_at?->format('M d, Y') }}</td>
          <td>
            <div class="row-actions justify-content-end">
              <button
                class="btn-icon text-brand"
                type="button"
                onclick='fillModalForm("permissionModal", @json($payload), "{{ route('settings.permissions.update', $permission) }}", "PUT")'>
                <i class="bi bi-pencil"></i>
              </button>

              <form action="{{ route('settings.permissions.destroy', $permission) }}" method="POST" data-delete-form data-name="{{ $permission->name }}">
                @csrf
                @method('DELETE')
                <button class="btn-icon text-danger" type="submit">
                  <i class="bi bi-trash"></i>
                </button>
              </form>
            </div>
          </td>
        </tr>
      @empty
        <tr>
          <td colspan="5" class="text-center text-muted py-4">No permissions found.</td>
        </tr>
      @endforelse
    </tbody>
  </table>
</div>
