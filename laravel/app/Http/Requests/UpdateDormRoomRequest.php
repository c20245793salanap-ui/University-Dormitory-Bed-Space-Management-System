<?php

namespace App\Http\Requests;

use App\Models\DormRoom;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDormRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $room = $this->route('dorm_room');
        $buildingId = $this->input(
            'dorm_building_id',
            $room instanceof DormRoom ? $room->dorm_building_id : null,
        );
        $roomNumberRule = Rule::unique('dorm_rooms', 'room_number')
            ->where('dorm_building_id', $buildingId);

        if ($room instanceof DormRoom) {
            $roomNumberRule->ignore($room);
        }

        return [
            'dorm_building_id' => ['sometimes', 'required', 'integer', 'exists:dorm_buildings,id'],
            'room_number' => ['sometimes', 'required', 'string', 'max:20', $roomNumberRule],
            'floor_number' => ['sometimes', 'required', 'integer', 'min:0', 'max:255'],
            'capacity' => ['sometimes', 'required', 'integer', 'min:1', 'max:100'],
            'room_type' => ['sometimes', 'required', Rule::in(['single', 'double', 'shared'])],
            'status' => ['sometimes', 'required', Rule::in(['active', 'maintenance', 'inactive'])],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'dorm_building_id.exists' => 'The selected dorm building does not exist.',
            'room_number.unique' => 'That room number is already used in this building.',
            'capacity.min' => 'A room must have at least one bed slot.',
            'capacity.max' => 'A room cannot have more than 100 bed slots.',
            'room_type.in' => 'Choose single, double, or shared room type.',
        ];
    }
}
