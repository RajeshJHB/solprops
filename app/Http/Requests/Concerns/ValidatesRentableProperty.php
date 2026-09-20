<?php

namespace App\Http\Requests\Concerns;

use App\Models\Property;
use App\Models\Unit;
use Illuminate\Validation\Validator;

trait ValidatesRentableProperty
{
    /**
     * @return array<string, mixed>
     */
    protected function physicalPropertyRules(): array
    {
        return [
            'unit_name' => ['required', 'string', 'max:255'],
            'unit_address' => ['required', 'string', 'max:255'],
            'unit_size' => ['nullable', 'string', 'max:50'],
            'bedrooms' => ['nullable', 'integer', 'min:0', 'max:50'],
            'bathrooms' => ['nullable', 'integer', 'min:0', 'max:50'],
            'lounge' => ['sometimes', 'boolean'],
            'dining' => ['sometimes', 'boolean'],
            'kitchen' => ['sometimes', 'boolean'],
            'open_plan' => ['sometimes', 'boolean'],
            'parking_covered' => ['nullable', 'integer', 'min:0', 'max:50'],
            'parking_open' => ['nullable', 'integer', 'min:0', 'max:50'],
            'description' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'unit_name' => 'property name',
            'unit_address' => 'billing ref',
            'unit_size' => 'property size',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function physicalAttributes(): array
    {
        return [
            'unit_name' => $this->validated('unit_name'),
            'unit_address' => $this->validated('unit_address'),
            'unit_size' => $this->validated('unit_size'),
            'bedrooms' => $this->validated('bedrooms'),
            'bathrooms' => $this->validated('bathrooms'),
            'lounge' => $this->boolean('lounge'),
            'dining' => $this->boolean('dining'),
            'kitchen' => $this->boolean('kitchen'),
            'open_plan' => $this->boolean('open_plan'),
            'parking_covered' => $this->validated('parking_covered') ?? 0,
            'parking_open' => $this->validated('parking_open') ?? 0,
            'description' => $this->validated('description'),
        ];
    }

    protected function preparePhysicalFields(): void
    {
        $this->merge([
            'lounge' => $this->boolean('lounge'),
            'dining' => $this->boolean('dining'),
            'kitchen' => $this->boolean('kitchen'),
            'open_plan' => $this->boolean('open_plan'),
            'unit_address' => $this->filled('unit_address') ? trim((string) $this->input('unit_address')) : null,
            'unit_name' => $this->filled('unit_name') ? trim((string) $this->input('unit_name')) : null,
            'main_address' => $this->filled('main_address') ? trim((string) $this->input('main_address')) : null,
            'property_id' => $this->filled('property_id') ? $this->integer('property_id') : null,
        ]);
    }

    protected function uniqueSubAddressAfter(?Property $building, ?int $ignoreUnitId = null): callable
    {
        return function (Validator $validator) use ($building, $ignoreUnitId): void {
            $subAddress = trim((string) $this->input('unit_address', ''));
            $workspaceId = $this->user()?->activeWorkspaceId();

            if ($subAddress === '' || ! $workspaceId || ! $building) {
                return;
            }

            if (Unit::subAddressIsTaken(
                $workspaceId,
                $subAddress,
                $building->id,
                null,
                $ignoreUnitId,
            )) {
                $validator->errors()->add(
                    'unit_address',
                    'This billing ref is already used on this building.',
                );
            }
        };
    }

    protected function uniquePropertyNameAfter(?Property $building, ?int $ignoreUnitId = null): callable
    {
        return function (Validator $validator) use ($building, $ignoreUnitId): void {
            $name = trim((string) $this->input('unit_name', ''));
            $workspaceId = $this->user()?->activeWorkspaceId();
            $mainAddress = $building?->building_address
                ?: trim((string) $this->input('main_address', ''));

            if ($name === '' || ! $workspaceId) {
                return;
            }

            if (Unit::propertyNameIsTaken(
                $workspaceId,
                $name,
                $building?->id,
                $mainAddress !== '' ? $mainAddress : null,
                $ignoreUnitId,
            )) {
                $validator->errors()->add(
                    'unit_name',
                    'This property name is already used at this main address.',
                );
            }
        };
    }
}
