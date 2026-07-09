<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Session</th><th>Start Date</th><th>End Date</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
@forelse($sessions as $session)
@php($payload=['name'=>$session->name,'start_date'=>$session->start_date?->format('Y-m-d'),'end_date'=>$session->end_date?->format('Y-m-d'),'status'=>$session->status])
<tr><td class="fw-semibold">{{ $session->name }}</td><td>{{ $session->start_date?->format('d M Y') ?: '—' }}</td><td>{{ $session->end_date?->format('d M Y') ?: '—' }}</td><td><span class="status-pill {{ $session->status === 'active' ? 'is-active' : 'is-inactive' }}"><i class="bi bi-circle-fill"></i> {{ ucfirst($session->status) }}</span></td><td><div class="row-actions justify-content-end"><button class="btn-icon text-brand" type="button" onclick='fillModalForm("sessionModal", @json($payload), "{{ route('academic.sessions.update', $session) }}", "PUT")'><i class="bi bi-pencil"></i></button><form action="{{ route('academic.sessions.destroy', $session) }}" method="POST" data-delete-form data-name="{{ $session->name }}">@csrf @method('DELETE')<button class="btn-icon text-danger" type="submit"><i class="bi bi-trash"></i></button></form></div></td></tr>
@empty
<tr><td colspan="5" class="text-center text-muted py-4">No sessions found.</td></tr>
@endforelse
</tbody></table></div>
