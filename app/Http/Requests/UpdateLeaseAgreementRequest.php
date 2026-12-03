<?php

namespace App\Http\Requests;

use App\Models\LeaseAgreement;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLeaseAgreementRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $agreement = $this->route('lease_agreement');

        return $this->user() instanceof User
            && $agreement instanceof LeaseAgreement
            && $this->user()->isOwner()
            && $agreement->tenancy->room->property->isOwnedBy($this->user());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'rules_json' => ['sometimes', 'required', 'array', 'max:50'],
            'rules_json.*' => ['required', 'boolean'],
            'generated_clause' => ['nullable', 'string', 'max:30000'],
            'start_date' => ['sometimes', 'required', 'date'],
            'end_date' => ['nullable', 'date', 'after:start_date'],
            'status' => ['sometimes', Rule::in(['draft', 'active', 'ended', 'cancelled'])],
            'file' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ];
    }
}
