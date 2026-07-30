<?php

namespace App\Models;

use App\Enums\IdDocumentType;
use App\Enums\PersonTitle;
use App\Enums\TenantPersonKind;
use App\Support\PersonName;
use Database\Factories\TenantPersonFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantPerson extends Model
{
    /** @use HasFactory<TenantPersonFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'kind',
        'title',
        'name',
        'middle_name',
        'surname',
        'phone',
        'email',
        'id_type',
        'id_number',
        'note',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => TenantPersonKind::class,
            'title' => PersonTitle::class,
            'id_type' => IdDocumentType::class,
            'sort_order' => 'integer',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function displayName(): string
    {
        return PersonName::format(
            $this->name,
            $this->surname,
            $this->middle_name,
            $this->title,
        );
    }
}
