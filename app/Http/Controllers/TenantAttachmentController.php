<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesPortfolio;
use App\Http\Middleware\EnsurePropertyManager;
use App\Http\Requests\TenantAttachmentStoreRequest;
use App\Models\Tenant;
use App\Models\TenantAttachment;
use App\Support\TenantAttachmentPreview;
use App\Support\TenantAttachmentUploader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantAttachmentController extends Controller implements HasMiddleware
{
    use ResolvesPortfolio;

    public static function middleware(): array
    {
        return [
            'auth',
            'verified',
            EnsurePropertyManager::class,
        ];
    }

    public function store(
        TenantAttachmentStoreRequest $request,
        Tenant $tenant,
        TenantAttachmentUploader $uploader,
    ): RedirectResponse {
        $workspace = $this->requireActiveRentalScope($request)->workspace();
        $this->ensurePortfolioOwns($workspace, $tenant->property_manager_id);

        $files = $this->uploadedAttachments($request);

        if ($files === []) {
            return back()
                ->withInput()
                ->withErrors(['attachments' => 'No valid file was received. Please choose a file and try again.']);
        }

        $stored = $uploader->storeMany($tenant, $files);

        if ($stored === 0) {
            return back()
                ->withInput()
                ->withErrors(['attachments' => 'The file could not be stored. Please try again with a PDF, JPG, PNG, DOC, or DOCX.']);
        }

        return redirect()
            ->route('tenants.edit', $tenant)
            ->with('success', $stored.' attachment(s) uploaded.');
    }

    public function download(Request $request, Tenant $tenant, TenantAttachment $attachment): StreamedResponse
    {
        $this->authorizeAttachment($request, $tenant, $attachment);

        return Storage::disk('local')->download($attachment->path, $attachment->original_name);
    }

    public function preview(Request $request, Tenant $tenant, TenantAttachment $attachment): Response
    {
        $this->authorizeAttachment($request, $tenant, $attachment);
        abort_unless(TenantAttachmentPreview::canPreview($attachment), 404);

        return Storage::disk('local')->response(
            $attachment->path,
            $attachment->original_name,
            [
                'Content-Disposition' => 'inline; filename="'.addslashes($attachment->original_name).'"',
            ],
        );
    }

    public function destroy(Request $request, Tenant $tenant, TenantAttachment $attachment): RedirectResponse|JsonResponse
    {
        $this->authorizeAttachment($request, $tenant, $attachment);

        $attachment->deleteFile();
        $attachment->delete();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['message' => 'Attachment removed.']);
        }

        return back()->with('success', 'Attachment removed.');
    }

    private function authorizeAttachment(Request $request, Tenant $tenant, TenantAttachment $attachment): void
    {
        $workspace = $this->requireActiveRentalScope($request)->workspace();
        $this->ensurePortfolioOwns($workspace, $tenant->property_manager_id);
        abort_unless($attachment->tenant_id === $tenant->id, 404);
    }

    /**
     * @return list<UploadedFile>
     */
    private function uploadedAttachments(Request $request): array
    {
        $files = $request->file('attachments', []);

        if ($files instanceof UploadedFile) {
            $files = [$files];
        }

        if (! is_array($files)) {
            return [];
        }

        return array_values(array_filter(
            $files,
            fn (mixed $file): bool => $file instanceof UploadedFile && $file->isValid()
        ));
    }
}
