<?php

use App\Enums\AppRole;
use App\Models\PropertyManager;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\TenantAttachment;
use App\Models\User;
use App\Support\TenantAttachmentUploader;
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

test('property managers can upload multiple tenant attachments', function () {
    Storage::fake('local');

    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    PropertyManager::factory()->for($user)->create();

    $creditCheck = UploadedFile::fake()->create('credit-check.pdf', 200, 'application/pdf');
    $idCopy = UploadedFile::fake()->image('id-copy.jpg');

    $this->actingAs($user)
        ->post(route('tenants.store'), [
            'name' => 'Jordan',
            'surname' => 'Patel',
            'attachments' => [$creditCheck, $idCopy],
        ])
        ->assertRedirect();

    $tenant = Tenant::query()->where('surname', 'Patel')->first();

    expect($tenant)->not->toBeNull()
        ->and($tenant->attachments)->toHaveCount(2)
        ->and($tenant->attachments->every(fn ($attachment) => $attachment->note === null))->toBeTrue();

    foreach ($tenant->attachments as $attachment) {
        Storage::disk('local')->assertExists($attachment->path);
    }
});

test('property managers can download and delete tenant attachments', function () {
    Storage::fake('local');

    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    $portfolio = PropertyManager::factory()->for($user)->create();
    $tenant = Tenant::factory()->for($portfolio)->create();

    $path = 'tenant-attachments/'.$portfolio->id.'/'.$tenant->id.'/demo.pdf';
    Storage::disk('local')->put($path, 'demo-content');

    $attachment = TenantAttachment::factory()->for($tenant)->create([
        'note' => 'Demo file',
        'original_name' => 'demo.pdf',
        'path' => $path,
        'mime_type' => 'application/pdf',
        'size' => 12,
    ]);

    $this->actingAs($user)
        ->get(route('tenants.attachments.download', [$tenant, $attachment]))
        ->assertOk();

    $this->actingAs($user)
        ->delete(route('tenants.attachments.destroy', [$tenant, $attachment]))
        ->assertRedirect();

    expect(TenantAttachment::query()->whereKey($attachment->id)->exists())->toBeFalse();
    Storage::disk('local')->assertMissing($path);
});

test('property managers can upload attachments via dedicated endpoint', function () {
    Storage::fake('local');

    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    $portfolio = PropertyManager::factory()->for($user)->create();
    $tenant = Tenant::factory()->for($portfolio)->create();

    $file = UploadedFile::fake()->create('credit-check.pdf', 200, 'application/pdf');

    $this->actingAs($user)
        ->post(route('tenants.attachments.store', $tenant), [
            'attachments' => [$file],
        ])
        ->assertRedirect(route('tenants.edit', $tenant))
        ->assertSessionHas('success', '1 attachment(s) uploaded.');

    $attachment = $tenant->fresh()->attachments->first();

    expect($tenant->fresh()->attachments)->toHaveCount(1)
        ->and($attachment->note)->toBeNull();
    Storage::disk('local')->assertExists($attachment->path);
});

test('property managers can save attachment notes with tenant details', function () {
    Storage::fake('local');

    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    $portfolio = PropertyManager::factory()->for($user)->create();
    $tenant = Tenant::factory()->for($portfolio)->create([
        'name' => 'Skye',
        'surname' => 'West',
    ]);
    $attachment = TenantAttachment::factory()->for($tenant)->create([
        'note' => null,
        'original_name' => 'credit-check.pdf',
    ]);

    $this->actingAs($user)
        ->put(route('tenants.update', $tenant), [
            'name' => 'Skye',
            'surname' => 'West',
            'primary_phone' => '0820000000',
            'attachment_notes' => [
                $attachment->id => 'Credit check March 2026',
            ],
        ])
        ->assertRedirect(route('tenants.show', $tenant));

    expect($attachment->fresh()->note)->toBe('Credit check March 2026')
        ->and($tenant->fresh()->primary_phone)->toBe('0820000000');

    $this->actingAs($user)
        ->put(route('tenants.update', $tenant), [
            'name' => 'Skye',
            'surname' => 'West',
            'primary_phone' => '0820000000',
            'attachment_notes' => [
                $attachment->id => 'Updated credit check',
            ],
        ])
        ->assertRedirect(route('tenants.show', $tenant));

    expect($attachment->fresh()->note)->toBe('Updated credit check');
});

test('uploaded attachments remain after saving tenant details', function () {
    Storage::fake('local');

    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    $portfolio = PropertyManager::factory()->for($user)->create();
    $tenant = Tenant::factory()->for($portfolio)->create([
        'name' => 'Skye',
        'surname' => 'West',
    ]);

    $file = UploadedFile::fake()->create('id-copy.pdf', 120, 'application/pdf');

    $this->actingAs($user)
        ->post(route('tenants.attachments.store', $tenant), [
            'attachments' => [$file],
        ])
        ->assertRedirect(route('tenants.edit', $tenant));

    expect($tenant->fresh()->attachments)->toHaveCount(1);

    $this->actingAs($user)
        ->put(route('tenants.update', $tenant), [
            'name' => 'Skye',
            'surname' => 'West',
            'primary_phone' => '0820000000',
        ])
        ->assertRedirect(route('tenants.show', $tenant));

    expect($tenant->fresh()->attachments)->toHaveCount(1)
        ->and($tenant->fresh()->attachments->first()->original_name)->toBe('id-copy.pdf');
});

test('uploader stores files using pathname when realpath is unavailable', function () {
    Storage::fake('local');

    $user = User::factory()->create();
    $portfolio = PropertyManager::factory()->for($user)->create();
    $tenant = Tenant::factory()->for($portfolio)->create();

    $tmp = tempnam(sys_get_temp_dir(), 'att');
    file_put_contents($tmp, '%PDF-1.4 pathname-store-test');

    $file = new class($tmp, 'pathname-test.pdf', 'application/pdf', UPLOAD_ERR_OK, true) extends UploadedFile
    {
        public function getRealPath(): string|false
        {
            return false;
        }
    };

    $stored = app(TenantAttachmentUploader::class)->storeMany(
        $tenant,
        [$file],
    );

    expect($stored)->toBe(1)
        ->and($tenant->fresh()->attachments)->toHaveCount(1)
        ->and($tenant->fresh()->attachments->first()->note)->toBeNull();

    Storage::disk('local')->assertExists($tenant->fresh()->attachments->first()->path);

    @unlink($tmp);
});

test('property managers can preview image and pdf attachments', function () {
    Storage::fake('local');

    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    $portfolio = PropertyManager::factory()->for($user)->create();
    $tenant = Tenant::factory()->for($portfolio)->create();

    $path = 'tenant-attachments/'.$portfolio->id.'/'.$tenant->id.'/id.jpg';
    Storage::disk('local')->put($path, 'fake-image');

    $attachment = TenantAttachment::factory()->for($tenant)->create([
        'note' => 'ID photo',
        'original_name' => 'id.jpg',
        'path' => $path,
        'mime_type' => 'image/jpeg',
        'size' => 10,
    ]);

    $this->actingAs($user)
        ->get(route('tenants.attachments.preview', [$tenant, $attachment]))
        ->assertOk();
});
