<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDormRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'dorm_building_id' => ['required', 'integer', 'exists:dorm_buildings,id'],
            'room_number' => [
                'required',
                'string',
                'max:20',
                Rule::unique('dorm_rooms', 'room_number')
                    ->where('dorm_building_id', $this->input('dorm_building_id')),
            ],
            'floor_number' => ['required', 'integer', 'min:0', 'max:255'],
            'capacity' => ['required', 'integer', 'min:1', 'max:100'],
            'room_type' => ['required', Rule::in(['single', 'double', 'shared'])],
            'status' => ['sometimes', Rule::in(['active', 'maintenance', 'inactive'])],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'dorm_building_id.required' => 'Select a dorm building.',
            'dorm_building_id.exists' => 'The selected dorm building does not exist.',
            'room_number.required' => 'Enter a room number.',
            'room_number.unique' => 'That room number is already used in this building.',
            'capacity.min' => 'A room must have at least one bed slot.',
            'capacity.max' => 'A room cannot have more than 100 bed slots.',
            'room_type.in' => 'Choose single, double, or shared room type.',
        ];
    }
}
