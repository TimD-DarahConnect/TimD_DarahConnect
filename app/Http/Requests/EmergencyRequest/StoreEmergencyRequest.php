<?php

namespace App\Http\Requests\EmergencyRequest;

class StoreEmergencyRequest extends BaseEmergencyRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSeeker() === true;
    }

    protected function prepareForValidation(): void
    {
        $action = $this->input('submit_action', 'submit');
        $resolved = in_array($action, ['draft', 'submit'], true) ? $action : 'submit';

        $this->trimEmergencyTextFields($resolved);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isFinalSubmit = $this->input('submit_action') === 'submit';

        return $this->buildEmergencyRules(['draft', 'submit'], $isFinalSubmit, $isFinalSubmit, true);
    }
}
