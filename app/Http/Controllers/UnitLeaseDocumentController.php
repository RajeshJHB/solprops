<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesPortfolio;
use App\Http\Middleware\EnsurePropertyManager;
use App\Http\Requests\UnitLeaseDocumentStoreRequest;
use App\Models\Unit;
use App\Models\UnitLeaseDocument;
use App\Support\UnitLeaseDocumentPreview;
use App\Support\UnitLeaseDocumentUploader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UnitLeaseDocumentController extends Controller implements HasMiddleware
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
        UnitLeaseDocumentStoreRequest $request,
        Unit $unit,
        UnitLeaseDocumentUploader $uploader,
    ): RedirectResponse {
        $this->ensurePortfolioOwns($this->portfolio($request), $unit->property_manager_id);

        $files = $this->uploadedDocuments($request);

        if ($files === []) {
            return back()
                ->withInput()
                ->withErrors(['lease_documents' => 'No valid file was received. Please choose a file and try again.']);
        }

        $stored = $uploader->storeMany($unit, $files);

        if ($stored === 0) {
            return back()
                ->withInput()
                ->withErrors(['lease_documents' => 'The file could not be stored. Please try again with a PDF, JPG, PNG, DOC, or DOCX.']);
        }

        return redirect()
            ->route('units.edit', $unit)
            ->with('success', $stored.' lease document(s) uploaded.');
    }

    public function download(Request $request, Unit $unit, UnitLeaseDocument $document): StreamedResponse
    {
        $this->authorizeDocument($request, $unit, $document);

        return Storage::disk('local')->download($document->path, $document->original_name);
    }

    public function preview(Request $request, Unit $unit, UnitLeaseDocument $document): Response
    {
        $this->authorizeDocument($request, $unit, $document);
        abort_unless(UnitLeaseDocumentPreview::canPreview($document), 404);

        return Storage::disk('local')->response(
            $document->path,
            $document->original_name,
            [
                'Content-Disposition' => 'inline; filename="'.addslashes($document->original_name).'"',
            ],
        );
    }

    public function destroy(Request $request, Unit $unit, UnitLeaseDocument $document): RedirectResponse|JsonResponse
    {
        $this->authorizeDocument($request, $unit, $document);

        $document->deleteFile();
        $document->delete();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['message' => 'Lease document removed.']);
        }

        return back()->with('success', 'Lease document removed.');
    }

    private function authorizeDocument(Request $request, Unit $unit, UnitLeaseDocument $document): void
    {
        $this->ensurePortfolioOwns($this->portfolio($request), $unit->property_manager_id);
        abort_unless($document->unit_id === $unit->id, 404);
    }

    /**
     * @return list<UploadedFile>
     */
    private function uploadedDocuments(Request $request): array
    {
        $files = $request->file('lease_documents', []);

        if ($files instanceof UploadedFile) {
            $files = [$files];
        }

        if (! is_array($files)) {
            return [];
        }

        return array_values(array_filter(
            $files,
            function (mixed $file): bool {
                if (! $file instanceof UploadedFile || ! $file->isValid()) {
                    return false;
                }

                $pathname = $file->getPathname();

                return is_string($pathname) && $pathname !== '' && is_file($pathname);
            }
        ));
    }
}
