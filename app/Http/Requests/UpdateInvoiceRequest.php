<?php

namespace App\Http\Requests;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateInvoiceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $invoice = $this->route('invoice');

        return $this->user() instanceof User
            && $invoice instanceof Invoice
            && $this->user()->isOwner()
            && $invoice->tenancy->room->property->isOwnedBy($this->user())
            && ! $invoice->payments()->exists();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'room_fee' => ['sometimes', 'required', 'integer', 'min:0', 'max:999999999999'],
            'utility_fee' => ['sometimes', 'required', 'integer', 'min:0', 'max:999999999999'],
            'due_date' => ['sometimes', 'required', 'date'],
        ];
    }
}
