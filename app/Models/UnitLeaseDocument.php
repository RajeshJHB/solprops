<?php

namespace App\Models;

use App\Support\UnitLeaseDocumentPreview;
use Database\Factories\UnitLeaseDocumentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class UnitLeaseDocument extends Model
{
    /** @use HasFactory<UnitLeaseDocumentFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'unit_id',
        'original_name',
        'path',
        'mime_type',
        'size',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function deleteFile(): void
    {
        if ($this->path) {
            Storage::disk('local')->delete($this->path);
        }
    }

    public function humanSize(): string
    {
        $bytes = max(0, (int) $this->size);

        if ($bytes < 1024) {
            return $bytes.' B';
        }

        if ($bytes < 1048576) {
            return round($bytes / 1024, 1).' KB';
        }

        return round($bytes / 1048576, 1).' MB';
    }

    public function canPreview(): bool
    {
        return UnitLeaseDocumentPreview::canPreview($this);
    }

    public function previewKind(): ?string
    {
        return UnitLeaseDocumentPreview::previewKind($this);
    }
}
