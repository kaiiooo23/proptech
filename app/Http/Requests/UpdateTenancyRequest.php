<?php

namespace App\Http\Requests;

use App\Models\Tenancy;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTenancyRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $tenancy = $this->route('tenancy');

        return $this->user() instanceof User
            && $tenancy instanceof Tenancy
            && $this->user()->isOwner()
            && $tenancy->room->property->isOwnedBy($this->user());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'in:ended'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ];
    }
}
