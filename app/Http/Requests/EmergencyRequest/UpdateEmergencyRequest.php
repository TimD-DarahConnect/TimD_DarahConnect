<?php

namespace App\Http\Requests\EmergencyRequest;

use App\Enums\BloodRequestStatus;
use App\Models\BloodRequest;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;

class UpdateEmergencyRequest extends BaseEmergencyRequest
{
    public function authorize(): Response|bool
    {
        $bloodRequest = $this->bloodRequestRecord();

        return $bloodRequest instanceof BloodRequest
            ? Gate::inspect('update', $bloodRequest)
            : false;
    }

    protected function prepareForValidation(): void
    {
        $rawAction = $this->input('submit_action');
        $resolved = is_string($rawAction) && $rawAction !== '' ? trim($rawAction) : 'submit';

        $this->trimEmergencyTextFields($resolved);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $bloodRequest = $this->bloodRequestRecord();
        $isCurrentlyDraft = $bloodRequest?->status === BloodRequestStatus::DRAFT;
        $allowedActions = $isCurrentlyDraft ? ['draft', 'submit'] : ['submit'];
        $isFinalSubmit = $this->input('submit_action') !== 'draft';
        $requiresNewReferralUpload = $isFinalSubmit && ! ($bloodRequest?->hasReferralLetter() ?? false);

        return $this->buildEmergencyRules($allowedActions, $isFinalSubmit, $requiresNewReferralUpload, $isFinalSubmit);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge(
            ['submit_action.in' => 'Permohonan yang sudah masuk antrean verifikasi tidak dapat dikembalikan menjadi draf.'],
            parent::messages()
        );
    }

    private function bloodRequestRecord(): ?BloodRequest
    {
        $routeModel = $this->route('bloodRequest');

        return $routeModel instanceof BloodRequest ? $routeModel : null;
    }
}
