<?php

namespace Database\Factories;

use App\Models\Unit;
use App\Models\UnitLeaseDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UnitLeaseDocument>
 */
class UnitLeaseDocumentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'unit_id' => Unit::factory(),
            'original_name' => fake()->word().'.pdf',
            'path' => 'lease-documents/'.fake()->uuid().'.pdf',
            'mime_type' => 'application/pdf',
            'size' => fake()->numberBetween(1024, 204800),
        ];
    }
}
