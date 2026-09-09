<?php

namespace Database\Factories;

use App\Enums\JournalKind;
use App\Models\JournalType;
use App\Models\PropertyManager;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<JournalType>
 */
class JournalTypeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'property_manager_id' => PropertyManager::factory(),
            'kind' => fake()->randomElement([JournalKind::Debit, JournalKind::Credit]),
            'name' => Str::title($name),
            'slug' => Str::slug($name),
            'sort_order' => 0,
            'is_default' => false,
            'calculation_factor' => 1,
            'include_tax' => false,
        ];
    }
}
