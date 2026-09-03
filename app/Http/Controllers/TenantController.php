<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesPortfolio;
use App\Http\Middleware\EnsurePropertyManager;
use App\Http\Requests\TenantStoreRequest;
use App\Http\Requests\TenantUpdateRequest;
use App\Models\Tenant;
use App\Support\TenantAttachmentUploader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class TenantController extends Controller implements HasMiddleware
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

    public function index(Request $request): View
    {
        $workspace = $this->rentalScope($request)->workspace();

        return view('tenants.index', [
            'tenants' => $workspace
                ? $workspace->tenants()->orderBy('surname')->get()
                : collect(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->requireActiveRentalScope($request);

        return view('tenants.create');
    }

    public function store(TenantStoreRequest $request, TenantAttachmentUploader $uploader): RedirectResponse|JsonResponse
    {
        $workspace = $this->requireActiveRentalScope($request)->workspace();
        $data = $request->safe()->except(['attachments', 'note', 'credit_check']);

        $tenant = $workspace->tenants()->create($data);

        $uploader->storeMany(
            $tenant,
            $this->uploadedAttachments($request),
            $request->input('note'),
        );

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'redirect' => route('tenants.show', $tenant),
                'message' => 'Tenant created.',
            ]);
        }

        return redirect()->route('tenants.show', $tenant)->with('success', 'Tenant created. Open Edit to add contacts, occupants, and attachments.');
    }

    public function show(Request $request, Tenant $tenant): View
    {
        $workspace = $this->requireActiveRentalScope($request)->workspace();
        $this->ensurePortfolioOwns($workspace, $tenant->property_manager_id);

        $tenant->load(['units.property', 'contacts', 'occupants', 'attachments']);

        return view('tenants.show', compact('tenant'));
    }

    public function edit(Request $request, Tenant $tenant): View
    {
        $workspace = $this->requireActiveRentalScope($request)->workspace();
        $this->ensurePortfolioOwns($workspace, $tenant->property_manager_id);

        $tenant->load(['attachments', 'contacts', 'occupants']);

        return view('tenants.edit', compact('tenant'));
    }

    public function update(TenantUpdateRequest $request, Tenant $tenant, TenantAttachmentUploader $uploader): RedirectResponse|JsonResponse
    {
        $workspace = $this->requireActiveRentalScope($request)->workspace();
        $this->ensurePortfolioOwns($workspace, $tenant->property_manager_id);

        $data = $request->safe()->except(['attachments', 'attachment_notes', 'note', 'credit_check']);

        $tenant->update($data);

        $this->syncAttachmentNotes($tenant, $request->input('attachment_notes', []));

        $uploader->storeMany(
            $tenant,
            $this->uploadedAttachments($request),
        );

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'redirect' => route('tenants.show', $tenant),
                'message' => 'Tenant updated.',
            ]);
        }

        return redirect()
            ->route('tenants.show', $tenant)
            ->with('success', 'Tenant updated.');
    }

    public function destroy(Request $request, Tenant $tenant): RedirectResponse
    {
        $workspace = $this->requireActiveRentalScope($request)->workspace();
        $this->ensurePortfolioOwns($workspace, $tenant->property_manager_id);

        $tenant->load('attachments');

        foreach ($tenant->attachments as $attachment) {
            $attachment->deleteFile();
        }

        if ($tenant->credit_check_path) {
            Storage::disk('local')->delete($tenant->credit_check_path);
        }

        $tenant->delete();

        return redirect()->route('tenants.index')->with('success', 'Tenant deleted.');
    }

    /**
     * @param  array<string|int, mixed>  $notes
     */
    private function syncAttachmentNotes(Tenant $tenant, array $notes): void
    {
        if ($notes === []) {
            return;
        }

        $attachments = $tenant->attachments()->whereKey(array_keys($notes))->get()->keyBy('id');

        foreach ($notes as $attachmentId => $note) {
            $attachment = $attachments->get((int) $attachmentId);

            if (! $attachment) {
                continue;
            }

            $normalized = is_string($note) ? trim($note) : '';

            $attachment->update([
                'note' => $normalized !== '' ? $normalized : null,
            ]);
        }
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
