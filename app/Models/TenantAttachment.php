<?php

namespace App\Models;

use App\Support\TenantAttachmentPreview;
use Database\Factories\TenantAttachmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class TenantAttachment extends Model
{
    /** @use HasFactory<TenantAttachmentFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'original_name',
        'note',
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

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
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
        return TenantAttachmentPreview::canPreview($this);
    }

    public function previewKind(): ?string
    {
        return TenantAttachmentPreview::previewKind($this);
    }
}
