<?php

namespace App\Http\Requests;

use App\Models\Room;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoomRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $room = $this->route('room');

        return $this->user() instanceof User
            && $room instanceof Room
            && $this->user()->isOwner()
            && $room->isManagedBy($this->user());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'room_number' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('rooms', 'room_number')->where('property_id', $this->user()->properties()->value('id'))->ignore($this->route('room')->id)],
            'type' => ['sometimes', 'required', Rule::in(['Standard', 'Deluxe'])],
            'monthly_price' => ['sometimes', 'required', 'integer', 'min:0', 'max:999999999999'],
            'status' => ['sometimes', Rule::in(['available', 'maintenance'])],
        ];
    }
}
