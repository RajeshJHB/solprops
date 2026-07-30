<?php

namespace App\Support;

use App\Models\Tenant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class TenantAttachmentUploader
{
    /**
     * @param  list<UploadedFile>  $files
     * @return int Number of attachments stored
     */
    public function storeMany(Tenant $tenant, array $files, ?string $note = null): int
    {
        $stored = 0;
        $note = filled($note) ? trim($note) : null;

        foreach ($files as $file) {
            if (! $this->isUsableUpload($file)) {
                continue;
            }

            $path = $this->storeUpload($tenant, $file);

            $tenant->attachments()->create([
                'original_name' => $file->getClientOriginalName(),
                'note' => $note,
                'path' => $path,
                'mime_type' => $file->getClientMimeType() ?: $file->getMimeType(),
                'size' => $file->getSize() ?: 0,
            ]);

            $stored++;
        }

        return $stored;
    }

    private function storeUpload(Tenant $tenant, UploadedFile $file): string
    {
        $directory = 'tenant-attachments/'.$tenant->property_manager_id.'/'.$tenant->id;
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
            throw new RuntimeException('Failed to store tenant attachment: '.$file->getClientOriginalName());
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
