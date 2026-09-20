<?php

use App\Enums\AppRole;
use App\Models\Landlord;
use App\Models\Property;
use App\Models\PropertyManager;
use App\Models\RentalPortfolio;
use App\Models\Role;
use App\Models\Unit;
use App\Models\UnitLease;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    foreach (AppRole::cases() as $role) {
        Role::query()->firstOrCreate(
            ['number' => $role->value],
            ['name' => $role->label()]
        );
    }
});

function portfolioUser(string $nickname = 'Portfolio A'): User
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    PropertyManager::factory()->for($user)->create(['nickname' => $nickname]);

    return $user->fresh(['propertyManager', 'roles']);
}

function leaseForWorkspace(PropertyManager $workspace): UnitLease
{
    $property = Property::factory()->for($workspace)->create();
    $landlord = Landlord::factory()->for($workspace)->create();
    $unit = Unit::factory()->create([
        'property_manager_id' => $workspace->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
    ]);

    return UnitLease::query()->where('unit_id', $unit->id)->first()
        ?? UnitLease::factory()->create([
            'property_manager_id' => $workspace->id,
            'property_id' => $property->id,
            'unit_id' => $unit->id,
            'landlord_id' => $landlord->id,
            'rental_id' => '1',
        ]);
}

test('the assign roles page does not include an active portfolio column', function () {
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::query()->where('number', AppRole::RoleManager->value)->first());

    $user = portfolioUser('User Workspace');
    $workspace = $user->propertyManager;
    $lease = leaseForWorkspace($workspace);

    $allocated = RentalPortfolio::factory()->create([
        'property_manager_id' => $workspace->id,
        'name' => 'Allocated Portfolio',
        'created_by' => $admin->id,
    ]);
    $allocated->unitLeases()->attach($lease->id);
    $allocated->assignUser($user, $admin);

    $this->actingAs($admin->fresh(['roles']))
        ->get(route('user-roles.index'))
        ->assertSuccessful()
        ->assertSee('User Role Assignment')
        ->assertSee($user->name)
        ->assertDontSee('Active portfolio')
        ->assertDontSee('name="users['.$user->id.'][active_rental_portfolio_id]"', false)
        ->assertDontSee('Allocated Portfolio');
});

test('saving user roles does not change the users active portfolio', function () {
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::query()->where('number', AppRole::RoleManager->value)->first());

    $user = portfolioUser('User Workspace');
    $workspace = $user->propertyManager;
    $lease = leaseForWorkspace($workspace);

    $portfolio = RentalPortfolio::factory()->create([
        'property_manager_id' => $workspace->id,
        'name' => 'Billing Set',
        'created_by' => $admin->id,
    ]);
    $portfolio->unitLeases()->attach($lease->id);
    $portfolio->assignUser($user, $admin);
    $user->forceFill(['active_rental_portfolio_id' => $portfolio->id])->save();

    $roleIds = $user->roles->pluck('id')->all();

    $this->actingAs($admin->fresh(['roles']))
        ->post(route('user-roles.bulk-update'), [
            'users' => [
                $user->id => [
                    'roles' => $roleIds,
                    'active_rental_portfolio_id' => null,
                ],
            ],
        ])
        ->assertRedirect(route('user-roles.index'));

    expect($user->fresh()->active_rental_portfolio_id)->toBe($portfolio->id);
});

test('dashboard lets users select an active portfolio and lists building and property names', function () {
    $user = portfolioUser('Hidden Workspace Nick');
    $workspace = $user->propertyManager;
    $workspace->forceFill(['display_name' => 'Acme Property Group'])->save();
    $lease = leaseForWorkspace($workspace);
    $lease->property->forceFill([
        'building_name' => 'River House',
        'building_nick_name' => 'RH',
    ])->save();
    $lease->unit->forceFill(['unit_name' => 'Shop A'])->save();

    $portfolio = RentalPortfolio::factory()->create([
        'property_manager_id' => $workspace->id,
        'name' => 'Visible Rental Set',
        'created_by' => $user->id,
    ]);
    $portfolio->unitLeases()->attach($lease->id);
    $portfolio->assignUser($user);

    $this->actingAs($user->fresh(['roles', 'propertyManager']))
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertSee('Property Manager')
        ->assertSee($user->name)
        ->assertSee('Portfolio')
        ->assertSee('Visible Rental Set')
        ->assertSee('Building Name')
        ->assertSee('Building Nickname')
        ->assertSee('Property Name')
        ->assertSee('Select a portfolio to see its buildings and properties')
        ->assertDontSee('River House')
        ->assertDontSee('Shop A')
        ->assertDontSee('— New portfolio —')
        ->assertDontSee('Create portfolio')
        ->assertDontSee('Delete portfolio')
        ->assertDontSee('Hidden Workspace Nick')
        ->assertDontSee('Acme Property Group');

    $user->forceFill(['active_rental_portfolio_id' => $portfolio->id])->save();

    $this->actingAs($user->fresh(['roles', 'propertyManager', 'activeRentalPortfolio', 'rentalPortfolios']))
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertSee($user->name)
        ->assertDontSee('Acme Property Group')
        ->assertSee('River House')
        ->assertSee('RH')
        ->assertSee('Shop A')
        ->assertDontSee('Select a portfolio to see its buildings and properties')
        ->assertDontSee('Browse buildings')
        ->assertDontSee('Browse lease IDs');
});

test('users can still manage their own portfolios via portfolio endpoints', function () {
    $user = portfolioUser('Workspace');

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->post(route('portfolio.rental-portfolios.store'), [
            'name' => 'My Second Book',
        ])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasNoErrors();

    $portfolio = RentalPortfolio::query()->where('name', 'My Second Book')->first();

    expect($portfolio)->not->toBeNull()
        ->and($portfolio->property_manager_id)->toBe($user->propertyManager->id)
        ->and($portfolio->users()->pluck('users.id')->all())->toBe([$user->id])
        ->and($user->fresh()->active_rental_portfolio_id)->toBe($portfolio->id);

    $this->actingAs($user)
        ->put(route('portfolio.rental-portfolios.update', $portfolio), [
            'name' => 'Renamed Book',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($portfolio->fresh()->name)->toBe('Renamed Book');
});

test('users can delete one of their rental portfolios', function () {
    $user = portfolioUser('Workspace');
    $workspace = $user->propertyManager;

    $keep = RentalPortfolio::factory()->create([
        'property_manager_id' => $workspace->id,
        'name' => 'Keep Me',
        'created_by' => $user->id,
    ]);
    $keep->assignUser($user);

    $remove = RentalPortfolio::factory()->create([
        'property_manager_id' => $workspace->id,
        'name' => 'Remove Me',
        'created_by' => $user->id,
    ]);
    $remove->assignUser($user);
    $user->forceFill(['active_rental_portfolio_id' => $remove->id])->save();

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->delete(route('portfolio.rental-portfolios.destroy', $remove))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasNoErrors();

    expect(RentalPortfolio::query()->whereKey($remove->id)->exists())->toBeFalse()
        ->and($user->fresh()->active_rental_portfolio_id)->toBe($keep->id);
});

test('users cannot edit or delete a rental portfolio that is not allocated to them', function () {
    $user = portfolioUser('Workspace');
    $other = portfolioUser('Other Workspace');

    $portfolio = RentalPortfolio::factory()->create([
        'property_manager_id' => $other->propertyManager->id,
        'name' => 'Not Yours',
        'created_by' => $other->id,
    ]);
    $portfolio->assignUser($other);

    $this->actingAs($user)
        ->put(route('portfolio.rental-portfolios.update', $portfolio), [
            'name' => 'Stolen',
        ])
        ->assertForbidden();

    $this->actingAs($user)
        ->delete(route('portfolio.rental-portfolios.destroy', $portfolio))
        ->assertForbidden();

    expect($portfolio->fresh()->name)->toBe('Not Yours');
});

test('user can switch their active rental portfolio from the dashboard', function () {
    $user = portfolioUser('Workspace');
    $workspace = $user->propertyManager;
    $lease = leaseForWorkspace($workspace);

    $portfolio = RentalPortfolio::factory()->create([
        'property_manager_id' => $workspace->id,
        'name' => 'Switch Target',
        'created_by' => $user->id,
    ]);
    $portfolio->unitLeases()->attach($lease->id);
    $portfolio->assignUser($user);

    $this->actingAs($user->fresh(['roles']))
        ->from(route('dashboard'))
        ->put(route('portfolio.active'), [
            'active_rental_portfolio_id' => $portfolio->id,
        ])
        ->assertRedirect(route('dashboard'));

    expect($user->fresh()->active_rental_portfolio_id)->toBe($portfolio->id);
});

test('user cannot activate a rental portfolio that is not allocated to them', function () {
    $user = portfolioUser('Workspace');
    $other = portfolioUser('Other Workspace');
    $lease = leaseForWorkspace($other->propertyManager);

    $portfolio = RentalPortfolio::factory()->create([
        'property_manager_id' => $other->propertyManager->id,
        'name' => 'Not Yours',
        'created_by' => $other->id,
    ]);
    $portfolio->unitLeases()->attach($lease->id);
    $portfolio->assignUser($other);

    $this->actingAs($user->fresh(['roles']))
        ->from(route('dashboard'))
        ->put(route('portfolio.active'), [
            'active_rental_portfolio_id' => $portfolio->id,
        ])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasErrors('active_rental_portfolio_id');

    expect($user->fresh()->active_rental_portfolio_id)->toBeNull();
});

test('users can rename their active portfolio nickname when unique', function () {
    $user = portfolioUser('Original Nick');

    $this->actingAs($user)
        ->put(route('portfolio.nickname'), [
            'nickname' => 'Renamed Nick',
        ])
        ->assertRedirect();

    expect($user->fresh()->propertyManager->nickname)->toBe('Renamed Nick');
});

test('users cannot rename portfolio to an existing nickname', function () {
    portfolioUser('Taken Nick');
    $user = portfolioUser('My Nick');

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->put(route('portfolio.nickname'), [
            'nickname' => 'Taken Nick',
        ])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasErrors('nickname');
});
