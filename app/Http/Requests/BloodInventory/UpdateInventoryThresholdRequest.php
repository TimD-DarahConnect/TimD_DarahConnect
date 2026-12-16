<?php

namespace App\Http\Requests\BloodInventory;

use App\Enums\BloodComponent;
use App\Enums\BloodType;
use App\Enums\Rhesus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInventoryThresholdRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isUddStaff() || $user->isAdmin());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'facility_id' => ['nullable', 'integer', 'exists:facilities,id'],
            'blood_type' => ['required', 'string', Rule::in(BloodType::values())],
            'rhesus' => ['required', 'string', Rule::in(Rhesus::values())],
            'component_type' => ['required', 'string', Rule::in(BloodComponent::values())],
            'minimum_safe_bags' => ['required', 'integer', 'min:0', 'max:100'],
            'warning_buffer_bags' => ['required', 'integer', 'gte:minimum_safe_bags', 'max:200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'minimum_safe_bags.required' => 'Batas minimum stok kritis wajib diisi.',
            'warning_buffer_bags.gte' => 'Batas buffer waspada harus lebih besar atau sama dengan batas minimum kritis.',
        ];
    }
}
