<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateDormContractRequest extends DormitoryRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')],
            'bed_slot_id' => [
                'required',
                'integer',
                Rule::exists('bed_slots', 'id'),
                Rule::unique('dorm_contracts', 'bed_slot_id')
                    ->where(fn ($query) => $query->where('lease_status', 'Active'))
                    ->ignore($this->route('contract')),
            ],
            'monthly_rate' => ['required', 'numeric', 'min:0', 'regex:/^\d{1,6}(?:\.\d{1,2})?$/', 'max:999999.99'],
            'contract_start' => ['required', 'date'],
            'contract_end' => ['required', 'date', 'after_or_equal:contract_start'],
            'security_deposit' => ['required', 'numeric', 'min:0', 'regex:/^\d{1,6}(?:\.\d{1,2})?$/', 'max:999999.99'],
            'lease_status' => ['required', Rule::in(['Pending', 'Active'])],
        ];
    }

    public function messages(): array
    {
        return [
            'student_id.required' => 'Choose a student.',
            'student_id.exists' => 'Choose an existing student.',
            'bed_slot_id.required' => 'Choose a bed slot.',
            'bed_slot_id.exists' => 'Choose an existing bed slot.',
            'bed_slot_id.unique' => 'This bed slot already has an active contract.',
            'monthly_rate.required' => 'Enter the monthly rate.',
            'monthly_rate.regex' => 'The monthly rate must have at most 6 digits and up to 2 decimal places.',
            'monthly_rate.max' => 'The monthly rate must have at most 6 digits and up to 2 decimal places.',
            'contract_start.required' => 'Choose the contract start date.',
            'contract_end.required' => 'Choose the contract end date.',
            'contract_end.after_or_equal' => 'The contract end date must be on or after its start date.',
            'security_deposit.required' => 'Enter the security deposit.',
            'security_deposit.regex' => 'The security deposit must have at most 6 digits and up to 2 decimal places.',
            'security_deposit.max' => 'The security deposit must have at most 6 digits and up to 2 decimal places.',
            'lease_status.in' => 'Choose Pending or Active for the lease status.',
        ];
    }
}
