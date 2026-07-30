@if($attachment->canPreview())
    <button
        type="button"
        class="text-brand-hover hover:underline"
        data-tenant-attachment-preview
        data-preview-url="{{ route('tenants.attachments.preview', [$tenant, $attachment]) }}"
        data-preview-kind="{{ $attachment->previewKind() }}"
        data-preview-filename="{{ $attachment->original_name }}"
        data-download-url="{{ route('tenants.attachments.download', [$tenant, $attachment]) }}"
    >
        Preview
    </button>
@endif
<a href="{{ route('tenants.attachments.download', [$tenant, $attachment]) }}" class="text-brand-hover hover:underline">Download</a>
