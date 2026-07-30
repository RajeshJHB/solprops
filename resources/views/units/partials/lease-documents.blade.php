<div class="rounded-lg border border-slate-200 bg-white p-6">
    <h2 class="mb-2 text-sm font-semibold text-slate-800">Lease documents</h2>
    <p class="mb-3 text-xs text-slate-500">Upload one or many files. PDF, JPG, PNG, DOC/DOCX up to 10 MB each.</p>

    @if($errors->has('lease_documents') || $errors->has('lease_documents.0') || $errors->has('lease_documents.*'))
        <div class="mb-3 rounded border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
            {{ $errors->first('lease_documents') ?: $errors->first('lease_documents.0') ?: $errors->first('lease_documents.*') }}
        </div>
    @endif

    <ul class="mb-4 space-y-2">
        @forelse($unit->leaseDocuments as $document)
            <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm">
                <div>
                    <p class="font-medium text-slate-800">{{ $document->original_name }}</p>
                    <p class="text-xs text-slate-500">{{ $document->humanSize() }}</p>
                </div>
                <div class="flex items-center gap-3">
                    @if($document->canPreview())
                        <button
                            type="button"
                            class="text-brand-hover hover:underline"
                            data-unit-lease-preview
                            data-preview-url="{{ route('units.lease-documents.preview', [$unit, $document]) }}"
                            data-preview-kind="{{ $document->previewKind() }}"
                            data-preview-filename="{{ $document->original_name }}"
                            data-download-url="{{ route('units.lease-documents.download', [$unit, $document]) }}"
                        >
                            Preview
                        </button>
                    @endif
                    <a href="{{ route('units.lease-documents.download', [$unit, $document]) }}" class="text-brand-hover hover:underline">Download</a>
                    <form method="POST" action="{{ route('units.lease-documents.destroy', [$unit, $document]) }}" onsubmit="return confirm('Remove this lease document?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-red-600 hover:underline">Remove</button>
                    </form>
                </div>
            </li>
        @empty
            <li class="text-sm text-slate-500">No lease documents yet.</li>
        @endforelse
    </ul>

    <form
        method="POST"
        action="{{ route('units.lease-documents.store', $unit) }}"
        enctype="multipart/form-data"
        class="space-y-3"
        data-lease-upload-form
    >
        @csrf

        <div
            data-lease-upload-dropzone
            class="flex cursor-pointer flex-col items-center rounded-lg border-2 border-dashed border-slate-300 bg-slate-50 p-6 text-center transition-colors hover:border-brand hover:bg-white"
        >
            <p class="text-sm font-medium text-slate-700">Drag &amp; drop files here</p>
            <p class="mt-1 text-xs text-slate-500">or click to browse</p>
            <ul data-lease-upload-filenames class="mt-2 hidden space-y-1 text-sm font-semibold text-brand"></ul>
        </div>
        <input
            type="file"
            name="lease_documents[]"
            data-lease-upload-input
            multiple
            required
            accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,application/pdf,image/jpeg,image/png"
            class="sr-only"
        >

        <button type="submit" class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">
            Upload documents
        </button>
    </form>
</div>

<script>
(function () {
    const form = document.querySelector('[data-lease-upload-form]');
    if (!form) return;

    const dropzone = form.querySelector('[data-lease-upload-dropzone]');
    const input = form.querySelector('[data-lease-upload-input]');
    const list = form.querySelector('[data-lease-upload-filenames]');

    function showNames() {
        list.innerHTML = '';
        if (!input.files?.length) {
            list.classList.add('hidden');
            return;
        }
        Array.from(input.files).forEach((file) => {
            const item = document.createElement('li');
            item.textContent = file.name;
            list.appendChild(item);
        });
        list.classList.remove('hidden');
    }

    dropzone.addEventListener('click', () => input.click());
    dropzone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropzone.classList.add('border-brand', 'bg-brand-soft');
    });
    dropzone.addEventListener('dragleave', () => {
        dropzone.classList.remove('border-brand', 'bg-brand-soft');
    });
    dropzone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropzone.classList.remove('border-brand', 'bg-brand-soft');
        if (!e.dataTransfer.files.length) return;

        const transfer = new DataTransfer();
        Array.from(input.files || []).forEach((file) => transfer.items.add(file));
        Array.from(e.dataTransfer.files).forEach((file) => transfer.items.add(file));
        input.files = transfer.files;
        showNames();
    });
    input.addEventListener('change', showNames);
})();
</script>
