<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInvoiceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() instanceof User && $this->user()->isOwner();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tenancy_id' => ['required', 'integer', Rule::exists('tenancies', 'id')],
            'period_month' => ['required', 'date_format:Y-m'],
            'room_fee' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'utility_fee' => ['sometimes', 'integer', 'min:0', 'max:999999999999'],
            'due_date' => ['required', 'date', 'after_or_equal:today'],
        ];
    }
}
