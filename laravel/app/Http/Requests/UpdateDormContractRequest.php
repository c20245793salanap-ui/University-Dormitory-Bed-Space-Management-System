<?php

namespace App\Http\Requests;

use App\Models\DormContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateDormContractRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'student_id' => ['sometimes', 'required', 'integer', 'exists:students,id'],
            'bed_slot_id' => ['sometimes', 'required', 'integer', 'exists:bed_slots,id'],
            'start_date' => ['sometimes', 'required', 'date'],
            'end_date' => ['sometimes', 'nullable', 'date'],
            'monthly_rate' => ['sometimes', 'required', 'numeric', 'min:0'],
            'security_deposit' => ['sometimes', 'required', 'numeric', 'min:0'],
            'total_paid' => ['sometimes', 'required', 'numeric', 'min:0'],
            'status' => ['sometimes', 'required', Rule::in(['pending', 'active', 'completed', 'cancelled'])],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->hasAny(['start_date', 'end_date'])) {
                return;
            }

            $contract = $this->route('dorm_contract');
            $startDate = $this->input(
                'start_date',
                $contract instanceof DormContract ? $contract->start_date->toDateString() : null,
            );
            $endDate = array_key_exists('end_date', $this->all())
                ? $this->input('end_date')
                : ($contract instanceof DormContract ? $contract->end_date?->toDateString() : null);

            if ($startDate && $endDate && strtotime($endDate) < strtotime($startDate)) {
                $validator->errors()->add('end_date', 'The end date must be on or after the start date.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'student_id.exists' => 'Select an existing student.',
            'bed_slot_id.exists' => 'Select an existing bed slot.',
            'monthly_rate.min' => 'The monthly rate cannot be negative.',
            'security_deposit.min' => 'The security deposit cannot be negative.',
            'total_paid.min' => 'The total paid amount cannot be negative.',
            'status.in' => 'Choose pending, active, completed, or cancelled.',
        ];
    }
}
