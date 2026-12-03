<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTenancyRequest extends FormRequest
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
            'room_id' => ['required', 'integer', Rule::exists('rooms', 'id')->where(fn ($query) => $query->whereIn('property_id', $this->user()->properties()->select('id'))->where('status', 'available'))],
            'user_id' => ['nullable', 'required_without:tenant_name', 'integer', Rule::exists('users', 'id')->where('role', 'tenant')],
            'tenant_name' => ['nullable', 'required_without:user_id', 'string', 'max:255'],
            'tenant_email' => ['nullable', 'required_without:user_id', 'email', 'lowercase', 'max:255', Rule::unique('users', 'email')],
            'tenant_phone' => ['nullable', 'string', 'max:30'],
            'start_date' => ['required', 'date', 'before_or_equal:today'],
            'end_date' => ['nullable', 'date', 'after:start_date', 'after_or_equal:today'],
        ];
    }
}
