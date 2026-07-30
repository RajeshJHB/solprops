<div
    id="unit-lease-preview-modal"
    class="fixed inset-0 z-50 hidden"
    role="dialog"
    aria-modal="true"
    aria-labelledby="unit-lease-preview-title"
>
    <div class="absolute inset-0 bg-slate-900/40" id="unit-lease-preview-backdrop"></div>
    <div class="relative flex min-h-full items-center justify-center p-4">
        <div class="flex max-h-[90vh] w-full max-w-5xl flex-col rounded-lg border border-slate-200 bg-white shadow-xl">
            <div class="flex shrink-0 items-center justify-between gap-3 border-b border-slate-200 px-6 py-4">
                <h2 id="unit-lease-preview-title" class="truncate pr-4 text-lg font-bold text-slate-900">
                    Lease document preview
                </h2>
                <button
                    type="button"
                    id="unit-lease-preview-close"
                    class="shrink-0 text-2xl leading-none text-slate-500 hover:text-slate-800"
                    aria-label="Close"
                >&times;</button>
            </div>
            <div id="unit-lease-preview-loading" class="hidden px-6 py-12 text-center text-sm text-slate-500">
                Loading preview…
            </div>
            <div id="unit-lease-preview-error" class="hidden px-6 py-8 text-sm text-red-600"></div>
            <div id="unit-lease-preview-body" class="hidden min-h-0 flex-1 overflow-auto px-6 py-4">
                <iframe
                    id="unit-lease-preview-iframe"
                    class="hidden min-h-[70vh] w-full rounded border border-slate-200"
                    title="Lease document preview"
                ></iframe>
                <img
                    id="unit-lease-preview-image"
                    class="mx-auto hidden h-auto max-w-full rounded border border-slate-200"
                    alt=""
                >
            </div>
            <div class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-6 py-4">
                <p id="unit-lease-preview-filename" class="truncate text-sm text-slate-600"></p>
                <a
                    id="unit-lease-preview-download"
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
    const modal = document.getElementById('unit-lease-preview-modal');
    if (!modal) {
        return;
    }

    const backdrop = document.getElementById('unit-lease-preview-backdrop');
    const closeButton = document.getElementById('unit-lease-preview-close');
    const titleEl = document.getElementById('unit-lease-preview-title');
    const loadingEl = document.getElementById('unit-lease-preview-loading');
    const errorEl = document.getElementById('unit-lease-preview-error');
    const bodyEl = document.getElementById('unit-lease-preview-body');
    const iframeEl = document.getElementById('unit-lease-preview-iframe');
    const imageEl = document.getElementById('unit-lease-preview-image');
    const filenameEl = document.getElementById('unit-lease-preview-filename');
    const downloadEl = document.getElementById('unit-lease-preview-download');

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

        titleEl.textContent = filename || 'Lease document preview';
        filenameEl.textContent = filename || '';
        downloadEl.href = downloadUrl;

        if (previewKind === 'image') {
            bodyEl.classList.remove('hidden');
            imageEl.alt = filename || 'Lease document preview';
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
        const button = event.target.closest('[data-unit-lease-preview]');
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
