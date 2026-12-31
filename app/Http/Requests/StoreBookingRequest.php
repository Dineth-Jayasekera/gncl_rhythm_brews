<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'in:individual,table'],
            'ticket_category_id' => ['required_if:type,individual', 'nullable', 'integer'],
            'quantity' => ['required_if:type,individual', 'nullable', 'integer', 'min:1', 'max:1000'],
            'table_id' => ['required_if:type,table', 'nullable', 'integer'],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'mobile' => ['required', 'regex:/^\+?[0-9][0-9\s\-]{7,18}$/'],
            'special_requirements' => ['nullable', 'string', 'max:1000'],
            'attendees' => ['nullable', 'array', 'max:100'],
            'attendees.*.name' => ['nullable', 'string', 'max:120'],
            'attendees.*.phone' => ['nullable', 'string', 'max:30'],
        ];
    }

    public function messages(): array
    {
        return ['mobile.regex' => 'Please enter a valid mobile number.'];
    }
}
