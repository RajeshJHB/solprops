@php
    /** @var \App\Models\Tenant $tenant */
    /** @var \App\Models\TenantAttachment $attachment */
    $editable = $editable ?? false;
@endphp
<li class="flex flex-wrap items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
    <div class="min-w-[8rem] shrink-0">
        <p class="font-medium text-slate-800 truncate" title="{{ $attachment->original_name }}">{{ $attachment->original_name }}</p>
        <p class="text-xs text-slate-500">{{ $attachment->humanSize() }}</p>
    </div>

    @if($editable)
        <input
            type="text"
            form="tenant-details-form"
            name="attachment_notes[{{ $attachment->id }}]"
            value="{{ old('attachment_notes.'.$attachment->id, $attachment->note) }}"
            maxlength="255"
            placeholder="Add a description…"
            aria-label="Description for {{ $attachment->original_name }}"
            class="min-w-0 flex-1 rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30"
        >
    @else
        <p class="min-w-0 flex-1 text-slate-600">
            {{ $attachment->note ?: '—' }}
        </p>
    @endif

    <div class="flex shrink-0 items-center gap-3">
        @include('tenants.partials.attachment-actions', ['tenant' => $tenant, 'attachment' => $attachment])
        @if($editable)
            <form method="POST" action="{{ route('tenants.attachments.destroy', [$tenant, $attachment]) }}" onsubmit="return confirm('Remove this attachment?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-red-600 hover:underline">Remove</button>
            </form>
        @endif
    </div>
</li>
