<div
    id="tenant-attachment-preview-modal"
    class="fixed inset-0 z-50 hidden"
    role="dialog"
    aria-modal="true"
    aria-labelledby="tenant-attachment-preview-title"
>
    <div class="absolute inset-0 bg-slate-900/40" id="tenant-attachment-preview-backdrop"></div>
    <div class="relative flex min-h-full items-center justify-center p-4">
        <div class="flex max-h-[90vh] w-full max-w-5xl flex-col rounded-lg border border-slate-200 bg-white shadow-xl">
            <div class="flex shrink-0 items-center justify-between gap-3 border-b border-slate-200 px-6 py-4">
                <h2 id="tenant-attachment-preview-title" class="truncate pr-4 text-lg font-bold text-slate-900">
                    Attachment preview
                </h2>
                <button
                    type="button"
                    id="tenant-attachment-preview-close"
                    class="shrink-0 text-2xl leading-none text-slate-500 hover:text-slate-800"
                    aria-label="Close"
                >&times;</button>
            </div>
            <div id="tenant-attachment-preview-loading" class="hidden px-6 py-12 text-center text-sm text-slate-500">
                Loading preview…
            </div>
            <div id="tenant-attachment-preview-error" class="hidden px-6 py-8 text-sm text-red-600"></div>
            <div id="tenant-attachment-preview-body" class="hidden min-h-0 flex-1 overflow-auto px-6 py-4">
                <iframe
                    id="tenant-attachment-preview-iframe"
                    class="hidden min-h-[70vh] w-full rounded border border-slate-200"
                    title="Attachment preview"
                ></iframe>
                <img
                    id="tenant-attachment-preview-image"
                    class="mx-auto hidden h-auto max-w-full rounded border border-slate-200"
                    alt=""
                >
            </div>
            <div class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-6 py-4">
                <p id="tenant-attachment-preview-filename" class="truncate text-sm text-slate-600"></p>
                <a
                    id="tenant-attachment-preview-download"
                    href="#"
                    class="shrink-0 text-sm font-medium text-brand-hover hover:underline"
                >
                    Download
                </a>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('tenant-attachment-preview-modal');
    if (!modal) {
        return;
    }

    const backdrop = document.getElementById('tenant-attachment-preview-backdrop');
    const closeButton = document.getElementById('tenant-attachment-preview-close');
    const titleEl = document.getElementById('tenant-attachment-preview-title');
    const loadingEl = document.getElementById('tenant-attachment-preview-loading');
    const errorEl = document.getElementById('tenant-attachment-preview-error');
    const bodyEl = document.getElementById('tenant-attachment-preview-body');
    const iframeEl = document.getElementById('tenant-attachment-preview-iframe');
    const imageEl = document.getElementById('tenant-attachment-preview-image');
    const filenameEl = document.getElementById('tenant-attachment-preview-filename');
    const downloadEl = document.getElementById('tenant-attachment-preview-download');

    function resetPreview() {
        loadingEl.classList.add('hidden');
        errorEl.classList.add('hidden');
        bodyEl.classList.add('hidden');
        iframeEl.classList.add('hidden');
        imageEl.classList.add('hidden');
        iframeEl.removeAttribute('src');
        imageEl.removeAttribute('src');
        errorEl.textContent = '';
    }

    function openModal() {
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function closeModal() {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
        resetPreview();
    }

    function loadPreview(previewUrl, previewKind, filename, downloadUrl) {
        resetPreview();
        openModal();

        titleEl.textContent = filename || 'Attachment preview';
        filenameEl.textContent = filename || '';
        downloadEl.href = downloadUrl;

        if (previewKind === 'image') {
            bodyEl.classList.remove('hidden');
            imageEl.alt = filename || 'Attachment preview';
            imageEl.src = previewUrl;
            imageEl.classList.remove('hidden');
            return;
        }

        if (previewKind === 'pdf' || previewKind === 'text') {
            bodyEl.classList.remove('hidden');
            iframeEl.src = previewUrl;
            iframeEl.classList.remove('hidden');
            return;
        }

        errorEl.textContent = 'Preview is not available for this file type.';
        errorEl.classList.remove('hidden');
    }

    document.addEventListener('click', function (event) {
        const button = event.target.closest('[data-tenant-attachment-preview]');
        if (!button) {
            return;
        }

        event.preventDefault();
        loadPreview(
            button.dataset.previewUrl,
            button.dataset.previewKind,
            button.dataset.previewFilename || '',
            button.dataset.downloadUrl || button.dataset.previewUrl
        );
    });

    backdrop?.addEventListener('click', closeModal);
    closeButton?.addEventListener('click', closeModal);
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });
});
</script>
