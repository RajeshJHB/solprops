<div id="tenant-attachments" class="rounded-lg border border-slate-200 bg-slate-50 p-4">
    <h2 class="mb-2 text-sm font-semibold text-slate-700">Attachments</h2>
    <p class="mb-3 text-xs text-slate-500">Drag or browse a file to upload instantly, then add a description on that file’s row. Descriptions save with <span class="font-medium">Save</span>. PDF, JPG, PNG, DOC/DOCX up to 10 MB.</p>

    @if($errors->has('attachments') || $errors->has('attachments.0') || $errors->has('attachments.*') || $errors->has('note'))
        <div class="mb-3 rounded border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
            {{ $errors->first('attachments') ?: $errors->first('attachments.0') ?: $errors->first('attachments.*') ?: $errors->first('note') }}
        </div>
    @endif

    <ul class="mb-4 space-y-2">
        @forelse($tenant->attachments as $attachment)
            @include('tenants.partials.attachment-row', ['tenant' => $tenant, 'attachment' => $attachment, 'editable' => true])
        @empty
            <li class="text-sm text-slate-500">No attachments yet.</li>
        @endforelse
    </ul>

    <form
        method="POST"
        action="{{ route('tenants.attachments.store', $tenant) }}"
        enctype="multipart/form-data"
        class="space-y-3"
    >
        @csrf

        <div>
            <label class="mb-1 block text-sm font-medium">File</label>
            <div
                id="attachment-dropzone"
                class="flex cursor-pointer flex-col items-center rounded-lg border-2 border-dashed border-slate-300 bg-white p-6 text-center transition-colors hover:border-brand hover:bg-slate-50"
            >
                <p class="text-sm font-medium text-slate-700">Drag & drop a file here to upload</p>
                <p class="mt-1 text-xs text-slate-500">or click to browse</p>
                <p id="attachment-filename" class="mt-2 hidden text-sm font-semibold text-brand"></p>
            </div>
            <input
                type="file"
                name="attachments[]"
                id="tenant-attachment-input"
                required
                accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,application/pdf,image/jpeg,image/png"
                class="sr-only"
            >
        </div>
    </form>

    <script>
    (function() {
        const form = document.querySelector('#attachment-dropzone')?.closest('form');
        const dropzone = document.getElementById('attachment-dropzone');
        const input = document.getElementById('tenant-attachment-input');
        const filename = document.getElementById('attachment-filename');
        let uploading = false;

        if (!form || !dropzone || !input) {
            return;
        }

        dropzone.addEventListener('click', () => {
            if (!uploading) {
                input.click();
            }
        });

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

            if (uploading || !e.dataTransfer.files.length) {
                return;
            }

            assignFiles(e.dataTransfer.files);
            submitUpload();
        });

        input.addEventListener('change', () => {
            if (!input.files.length || uploading) {
                return;
            }

            submitUpload();
        });

        form.addEventListener('submit', () => {
            setUploadingState();
        });

        function assignFiles(fileList) {
            const transfer = new DataTransfer();
            Array.from(fileList).forEach((file) => transfer.items.add(file));
            input.files = transfer.files;
        }

        function submitUpload() {
            if (!input.files.length || uploading) {
                return;
            }

            setUploadingState();
            form.requestSubmit();
        }

        function setUploadingState() {
            uploading = true;
            dropzone.classList.add('pointer-events-none', 'opacity-60');
            filename.textContent = 'Uploading…';
            filename.classList.remove('hidden');
        }
    })();
    </script>
</div>
