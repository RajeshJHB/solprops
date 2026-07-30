<?php

namespace Database\Factories;

use App\Models\Tenant;
use App\Models\TenantAttachment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenantAttachment>
 */
class TenantAttachmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'original_name' => fake()->word().'.pdf',
            'note' => fake()->optional()->sentence(3),
            'path' => 'tenant-attachments/'.fake()->uuid().'.pdf',
            'mime_type' => 'application/pdf',
            'size' => fake()->numberBetween(1024, 500000),
        ];
    }
}
