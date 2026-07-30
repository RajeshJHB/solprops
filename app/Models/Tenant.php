<?php

namespace App\Models;

use App\Enums\IdDocumentType;
use App\Enums\PersonTitle;
use App\Enums\TenantPersonKind;
use App\Support\PersonName;
use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    /** @use HasFactory<TenantFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'property_manager_id',
        'user_id',
        'title',
        'name',
        'middle_name',
        'surname',
        'company_name',
        'company_registration_number',
        'tax_number',
        'primary_phone',
        'email',
        'id_type',
        'id_number',
        'work_address',
        'other_address',
        'reference',
        'other_information',
        'credit_check_path',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'title' => PersonTitle::class,
            'id_type' => IdDocumentType::class,
        ];
    }

    public function propertyManager(): BelongsTo
    {
        return $this->belongsTo(PropertyManager::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }

    public function people(): HasMany
    {
        return $this->hasMany(TenantPerson::class)->orderBy('sort_order')->orderBy('id');
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(TenantPerson::class)
            ->where('kind', TenantPersonKind::Contact)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function occupants(): HasMany
    {
        return $this->hasMany(TenantPerson::class)
            ->where('kind', TenantPersonKind::Occupant)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TenantAttachment::class)->latest();
    }

    public function displayName(): string
    {
        if (filled($this->company_name)) {
            return $this->company_name;
        }

        return PersonName::format(
            $this->name,
            $this->surname,
            $this->middle_name,
            $this->title,
        );
    }

    public function isCompany(): bool
    {
        return filled($this->company_name)
            || filled($this->company_registration_number)
            || filled($this->tax_number);
    }
}
