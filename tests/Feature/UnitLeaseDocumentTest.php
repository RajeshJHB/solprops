<?php

use App\Enums\AppRole;
use App\Enums\UnitConfiguration;
use App\Models\Landlord;
use App\Models\Property;
use App\Models\PropertyManager;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\UnitLeaseDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    foreach (AppRole::cases() as $role) {
        Role::query()->firstOrCreate(
            ['number' => $role->value],
            ['name' => $role->label()]
        );
    }
});

function leaseDocumentUnit(): array
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    $portfolio = PropertyManager::factory()->for($user)->create();
    $property = Property::factory()->for($portfolio)->create([
        'unit_configuration' => UnitConfiguration::Single,
    ]);
    $landlord = Landlord::factory()->for($portfolio)->create();
    $tenant = Tenant::factory()->for($portfolio)->create();
    $unit = Unit::factory()->create([
        'property_manager_id' => $portfolio->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => $tenant->id,
        'month_to_month' => true,
        'month_to_month_start_date' => '2026-07-01',
        'rental_active' => true,
        'unit_address' => 'A1',
        'unit_custom_id' => '1',
    ]);

    $user = $user->fresh(['propertyManager', 'roles']);
    activateRentalPortfolioFor($user, [$unit]);

    return [$user, $unit];
}

test('property managers can upload multiple lease documents on an existing unit', function () {
    Storage::fake('local');
    [$user, $unit] = leaseDocumentUnit();

    $this->actingAs($user)
        ->post(route('units.lease-documents.store', $unit), [
            'lease_documents' => [
                UploadedFile::fake()->create('lease-a.pdf', 100, 'application/pdf'),
                UploadedFile::fake()->image('id.jpg'),
            ],
        ])
        ->assertRedirect(route('units.edit', $unit));

    expect($unit->fresh()->leaseDocuments)->toHaveCount(2);
});

test('property managers can preview and delete lease documents', function () {
    Storage::fake('local');
    [$user, $unit] = leaseDocumentUnit();

    $path = 'lease-documents/'.$unit->property_manager_id.'/'.$unit->id.'/lease.pdf';
    Storage::disk('local')->put($path, '%PDF-1.4 test');

    $document = UnitLeaseDocument::query()->create([
        'unit_id' => $unit->id,
        'original_name' => 'lease.pdf',
        'path' => $path,
        'mime_type' => 'application/pdf',
        'size' => 12,
    ]);

    $this->actingAs($user)
        ->get(route('units.lease-documents.preview', [$unit, $document]))
        ->assertSuccessful();

    $this->actingAs($user)
        ->delete(route('units.lease-documents.destroy', [$unit, $document]))
        ->assertRedirect();

    expect(UnitLeaseDocument::query()->count())->toBe(0)
        ->and(Storage::disk('local')->exists($path))->toBeFalse();
});
