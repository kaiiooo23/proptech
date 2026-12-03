<?php

namespace App\Http\Requests;

use App\Models\MaintenanceTicket;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMaintenanceTicketRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $ticket = $this->route('maintenanceTicket');

        return $this->user() instanceof User
            && $ticket instanceof MaintenanceTicket
            && $this->user()->isOwner()
            && $ticket->tenancy->room->property->isOwnedBy($this->user());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['open', 'in_progress', 'resolved'])],
            'technician_category' => ['nullable', Rule::in(['plumbing', 'electrical', 'furniture', 'general', 'other'])],
            'urgency_level' => ['required', Rule::in(['low', 'normal', 'high', 'urgent'])],
            'resolution_notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
