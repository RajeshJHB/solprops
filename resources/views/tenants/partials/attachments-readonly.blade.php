<div id="tenant-attachments" class="rounded-lg border border-slate-200 bg-slate-50 p-4">
    <h2 class="mb-2 text-sm font-semibold text-slate-700">Attachments</h2>

    <ul class="space-y-2">
        @forelse($tenant->attachments as $attachment)
            @include('tenants.partials.attachment-row', ['tenant' => $tenant, 'attachment' => $attachment, 'editable' => false])
        @empty
            <li class="text-sm text-slate-500">No attachments yet. Add files when editing the tenant.</li>
        @endforelse
        @if($tenant->credit_check_path && $tenant->attachments->isEmpty())
            <li class="text-sm text-slate-600">Legacy credit check on file (re-upload under Attachments to manage it here).</li>
        @endif
    </ul>
</div>
