<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDormContractRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'bed_slot_id' => ['required', 'integer', 'exists:bed_slots,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'monthly_rate' => ['required', 'numeric', 'min:0'],
            'security_deposit' => ['sometimes', 'numeric', 'min:0'],
            'total_paid' => ['sometimes', 'numeric', 'min:0'],
            'status' => ['sometimes', Rule::in(['pending', 'active'])],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'student_id.exists' => 'Select an existing student.',
            'bed_slot_id.exists' => 'Select an existing bed slot.',
            'end_date.after_or_equal' => 'The contract end date must be on or after its start date.',
            'monthly_rate.min' => 'The monthly rate cannot be negative.',
            'security_deposit.min' => 'The security deposit cannot be negative.',
            'total_paid.min' => 'The total paid amount cannot be negative.',
            'status.in' => 'A new contract must be pending or active.',
        ];
    }
}
