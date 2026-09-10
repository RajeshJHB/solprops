<?php

namespace App\Http\Requests;

use App\Models\Manager;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ManagerUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isPropertyManager() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Manager $manager */
        $manager = $this->route('manager');
        $portfolioId = $this->user()?->activeWorkspaceId();

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('managers', 'name')
                    ->where('property_manager_id', $portfolioId)
                    ->ignore($manager->id),
            ],
            'address' => ['nullable', 'string'],
            'telephone' => ['nullable', 'string', 'max:50'],
            'note' => ['nullable', 'string'],
        ];
    }
}
