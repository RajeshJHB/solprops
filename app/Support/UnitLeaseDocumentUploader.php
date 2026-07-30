<?php

namespace App\Support;

use App\Models\Unit;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class UnitLeaseDocumentUploader
{
    /**
     * @param  list<UploadedFile>  $files
     * @return int Number of documents stored
     */
    public function storeMany(Unit $unit, array $files): int
    {
        $stored = 0;

        foreach ($files as $file) {
            if (! $this->isUsableUpload($file)) {
                continue;
            }

            $path = $this->storeUpload($unit, $file);

            $unit->leaseDocuments()->create([
                'original_name' => $file->getClientOriginalName(),
                'path' => $path,
                'mime_type' => $file->getClientMimeType() ?: $file->getMimeType(),
                'size' => $file->getSize() ?: 0,
            ]);

            $stored++;
        }

        return $stored;
    }

    private function storeUpload(Unit $unit, UploadedFile $file): string
    {
        $directory = 'lease-documents/'.$unit->property_manager_id.'/'.$unit->id;
        $path = $directory.'/'.$file->hashName();
        $pathname = $file->getPathname();

        // Use pathname (not getRealPath): on Windows, getRealPath() can return false
        // for valid PHP upload temp files, which makes Laravel's store()/putFileAs() fail.
        $stream = fopen($pathname, 'r');

        if ($stream === false) {
            throw new RuntimeException('Unable to read uploaded file: '.$file->getClientOriginalName());
        }

        try {
            $ok = Storage::disk('local')->put($path, $stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        if ($ok !== true) {
            throw new RuntimeException('Failed to store lease document: '.$file->getClientOriginalName());
        }

        return $path;
    }

    private function isUsableUpload(mixed $file): bool
    {
        if (! $file instanceof UploadedFile) {
            return false;
        }

        if (! $file->isValid()) {
            return false;
        }

        $pathname = $file->getPathname();

        return is_string($pathname) && $pathname !== '' && is_file($pathname);
    }
}
