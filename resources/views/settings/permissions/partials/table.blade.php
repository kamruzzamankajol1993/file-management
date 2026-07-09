<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Permission</th><th>Group</th><th>Guard</th><th>Created</th><th class="text-end">Actions</th></tr></thead><tbody>
@forelse($permissions as $permission)
@php($payload=['name'=>$permission->name,'group_name'=>$permission->group_name,'guard_name'=>$permission->guard_name])
<tr><td class="fw-semibold"><code>{{ $permission->name }}</code></td><td><span class="badge bg-primary-subtle text-primary">{{ $permission->group_name ?: 'General' }}</span></td><td>{{ $permission->guard_name }}</td><td>{{ $permission->created_at?->format('M d, Y') }}</td><td><div class="row-actions justify-content-end"><button class="btn-icon text-brand" type="button" onclick='fillModalForm("permissionModal", @json($payload), "{{ route('settings.permissions.update', $permission) }}", "PUT")'><i class="bi bi-pencil"></i></button><form action="{{ route('settings.permissions.destroy', $permission) }}" method="POST" data-delete-form data-name="{{ $permission->name }}">@csrf @method('DELETE')<button class="btn-icon text-danger" type="submit"><i class="bi bi-trash"></i></button></form></div></td></tr>
@empty
<tr><td colspan="5" class="text-center text-muted py-4">No permissions found.</td></tr>
@endforelse
</tbody></table></div>
