<div class="table-responsive">
    <table class="table align-middle">
        <thead>
            <tr>
                <th style="width:70px">SL</th>
                <th>Role</th>
                <th>Permissions</th>
                <th>Created</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($roles as $role)
                @php
                    $payload = [
                        'name' => $role->name,
                        'permissions' => $role->permissions->pluck('id')->map(fn($id) => (int) $id)->values()->all(),
                    ];
                    $serial = method_exists($roles, 'firstItem') ? ($roles->firstItem() + $loop->index) : $loop->iteration;
                @endphp
                <tr>
                    <td class="text-muted">{{ $serial }}</td>
                    <td class="fw-semibold">{{ $role->name }}</td>
                    <td>
                        <span class="badge bg-success-subtle text-success">{{ $role->permissions->count() }} permissions</span>
                        <div class="text-muted small mt-1">
                            {{ $role->permissions->take(6)->pluck('name')->join(', ') }}{{ $role->permissions->count() > 6 ? '...' : '' }}
                        </div>
                    </td>
                    <td>{{ $role->created_at?->format('M d, Y') }}</td>
                    <td>
                        <div class="row-actions justify-content-end">
                            <button class="btn-icon text-brand" type="button" onclick='fillModalForm("roleModal", @json($payload), "{{ route('settings.roles.update', $role) }}", "PUT")'>
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form action="{{ route('settings.roles.destroy', $role) }}" method="POST" data-delete-form data-name="{{ $role->name }}">
                                @csrf
                                @method('DELETE')
                                <button class="btn-icon text-danger" type="submit"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">No roles found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
