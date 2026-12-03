<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoomRequest extends FormRequest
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
            'room_number' => ['required', 'string', 'max:50', Rule::unique('rooms', 'room_number')->where('property_id', $this->user()->properties()->value('id'))],
            'type' => ['required', Rule::in(['Standard', 'Deluxe'])],
            'monthly_price' => ['required', 'integer', 'min:0', 'max:999999999999'],
        ];
    }
}
