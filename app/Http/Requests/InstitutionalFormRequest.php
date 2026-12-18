<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

abstract class InstitutionalFormRequest extends FormRequest
{
    protected function authorizeUddOrAdmin(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isUddStaff() || $user->isAdmin());
    }

    protected function authorizeFacilityOrAdmin(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isHospitalStaff() || $user->isUddStaff() || $user->isAdmin());
    }

    protected function normalizeUpperInput(string $field): void
    {
        if ($this->filled($field)) {
            $this->merge([$field => Str::upper(trim((string) $this->input($field)))]);
        }
    }

    protected function trimmedOrNull(string $field): ?string
    {
        return $this->filled($field) ? trim((string) $this->input($field)) : null;
    }

    protected function coldChainTemperatureRule(bool $required = true): string
    {
        return ($required ? 'required' : 'nullable').'|numeric|between:-40,40';
    }
}
